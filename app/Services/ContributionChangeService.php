<?php

namespace App\Services;

use App\ContributionChange;
use App\Member;
use App\MemberAuditLog;
use App\MemberType;
use Carbon\Carbon;

class ContributionChangeService
{
    /**
     * Fällige geplante Beitrags-/Typwechsel auf das Mitglied anwenden.
     */
    public function applyDue(?Carbon $asOf = null): int
    {
        $asOf ??= now();
        $applied = 0;

        $changes = ContributionChange::query()
            ->where('status', ContributionChange::STATUS_SCHEDULED)
            ->whereDate('effective_on', '<=', $asOf)
            ->orderBy('effective_on')
            ->orderBy('id')
            ->get();

        foreach ($changes as $change) {
            $member = Member::find($change->member_id);
            if (!$member) {
                $change->status = ContributionChange::STATUS_CANCELLED;
                $change->save();
                continue;
            }

            $from = $member->mitgliedsstatus;
            $member->mitgliedsstatus = $change->to_mitgliedsstatus;
            $member->save();

            $change->from_mitgliedsstatus = $change->from_mitgliedsstatus ?: $from;
            $change->status = ContributionChange::STATUS_APPLIED;
            $change->applied_at = now();
            $change->save();

            MemberAuditLog::record($member->id, 'contribution_change_applied', [
                'change_id' => $change->id,
                'from' => $from,
                'to' => $change->to_mitgliedsstatus,
                'custom_beitrag' => $change->custom_beitrag,
                'effective_on' => optional($change->effective_on)->format('Y-m-d'),
            ]);

            $applied++;
        }

        return $applied;
    }

    /**
     * Wechselstichtag des automatischen Mitgliedsart-Wechsels: der erste 1.1. am oder nach
     * "Eintritt + $months Monate" (frühestens der 1.1. nach dem Eintrittsjahr). Beiträge werden zum
     * Stichtag 1.1. des Beitragsjahres berechnet, daher wirkt ein Wechsel erst zum Jahreswechsel.
     *
     * Beispiel: Eintritt 15.03.2025, 0 Monate -> 01.01.2026; 24 Monate -> 15.03.2027 -> 01.01.2028.
     */
    public static function conversionDate(Carbon $eintritt, int $months): Carbon
    {
        $eintritt = $eintritt->copy()->startOfDay();
        $due = $eintritt->copy()->addMonthsNoOverflow(max(0, $months));
        $effective = Carbon::create($due->year, 1, 1)->startOfDay();
        if ($effective->lt($due)) {
            $effective->addYear();
        }
        while ($effective->lte($eintritt)) {
            $effective->addYear();
        }

        return $effective;
    }

    /**
     * Plant bzw. aktualisiert den automatischen Wechsel der Mitgliedsart (converts_to_code nach
     * converts_after_months), z. B. Start-up -> ordentliches Mitglied.
     */
    public function ensureConversion(Member $member): ?ContributionChange
    {
        $type = $member->type()->first();
        $target = $type?->converts_to_code;

        if (!$type || empty($target) || $type->converts_after_months === null || $target === $type->code) {
            $this->cancelConversion($member);

            return null;
        }

        if (empty($member->eintritt)) {
            return null;
        }

        $eintritt = $member->eintritt instanceof Carbon
            ? $member->eintritt->copy()
            : Carbon::parse($member->eintritt);

        $effectiveOn = self::conversionDate($eintritt, (int) $type->converts_after_months);

        $existingAuto = $this->autoScheduledQuery($member)->orderByDesc('id')->first();

        if ($existingAuto) {
            $dirty = false;
            if (optional($existingAuto->effective_on)->toDateString() !== $effectiveOn->toDateString()) {
                $existingAuto->effective_on = $effectiveOn;
                $dirty = true;
            }
            if ($existingAuto->to_mitgliedsstatus !== $target) {
                $existingAuto->to_mitgliedsstatus = $target;
                $dirty = true;
            }
            if ($existingAuto->from_mitgliedsstatus !== $type->code) {
                $existingAuto->from_mitgliedsstatus = $type->code;
                $dirty = true;
            }
            if ($dirty) {
                $existingAuto->note = $this->autoNote($type, $target);
                $existingAuto->save();
            }

            return $existingAuto;
        }

        $hasManualScheduled = ContributionChange::query()
            ->where('member_id', $member->id)
            ->where('status', ContributionChange::STATUS_SCHEDULED)
            ->where(function ($q) {
                $q->whereNull('note')
                    ->orWhere(function ($q2) {
                        $q2->where('note', 'not like', '%'.ContributionChange::AUTO_MARKER.'%')
                            ->where('note', 'not like', '%'.ContributionChange::LEGACY_AUTO_MARKER.'%');
                    });
            })
            ->exists();

        if ($hasManualScheduled) {
            return null;
        }

        $change = ContributionChange::create([
            'member_id' => $member->id,
            'effective_on' => $effectiveOn,
            'from_mitgliedsstatus' => $type->code,
            'to_mitgliedsstatus' => $target,
            'custom_beitrag' => null,
            'status' => ContributionChange::STATUS_SCHEDULED,
            'note' => $this->autoNote($type, $target),
            'created_by' => null,
        ]);

        MemberAuditLog::record($member->id, 'contribution_change_scheduled', [
            'change_id' => $change->id,
            'effective_on' => $change->effective_on->format('Y-m-d'),
            'to' => $change->to_mitgliedsstatus,
            'auto' => 'type-conversion',
        ]);

        return $change;
    }

    /**
     * Storniert geplante automatische Wechsel (z. B. nach manuellem Wechsel der Mitgliedsart).
     */
    public function cancelConversion(Member $member): int
    {
        $cancelled = 0;
        foreach ($this->autoScheduledQuery($member)->get() as $change) {
            $change->status = ContributionChange::STATUS_CANCELLED;
            $change->save();
            MemberAuditLog::record($member->id, 'contribution_change_cancelled', [
                'change_id' => $change->id,
                'auto' => 'type-conversion',
            ]);
            $cancelled++;
        }

        return $cancelled;
    }

    /**
     * Mitglieder, deren Mitgliedsart einen automatischen Wechsel vorsieht, nachziehen
     * (täglich vor applyDue).
     */
    public function ensureAllConversions(): int
    {
        $codes = MemberType::query()
            ->whereNotNull('converts_to_code')
            ->whereNotNull('converts_after_months')
            ->pluck('code')
            ->all();
        if ($codes === []) {
            return 0;
        }

        $ensured = 0;
        $members = Member::query()
            ->whereIn('mitgliedsstatus', $codes)
            ->where('approved', true)
            ->whereIn('status', ['d', 'e'])
            ->whereNotNull('eintritt')
            ->get();

        foreach ($members as $member) {
            if ($this->ensureConversion($member)) {
                $ensured++;
            }
        }

        return $ensured;
    }

    private function autoScheduledQuery(Member $member)
    {
        return ContributionChange::query()
            ->where('member_id', $member->id)
            ->where('status', ContributionChange::STATUS_SCHEDULED)
            ->where(function ($q) {
                $q->where('note', 'like', '%'.ContributionChange::AUTO_MARKER.'%')
                    ->orWhere('note', 'like', '%'.ContributionChange::LEGACY_AUTO_MARKER.'%');
            });
    }

    private function autoNote(MemberType $type, string $target): string
    {
        return 'Automatisch: '.$type->name.' → '.MemberType::nameFor($target).' ['.ContributionChange::AUTO_MARKER.']';
    }
}
