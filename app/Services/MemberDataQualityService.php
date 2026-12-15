<?php

namespace App\Services;

use App\Member;
use App\MemberTask;
use App\Support\SepaIbanSettings;

class MemberDataQualityService
{
    public function __construct(
        private readonly MemberLifecycleService $lifecycle
    ) {
    }

    /**
     * Erzeugt/aktualisiert systemische Aufgaben für Datenqualitätsprobleme.
     *
     * @return array{created: int, open: int}
     */
    public function run(): array
    {
        $created = 0;
        $activeStatuses = ['d', 'e'];
        $ibanChecks = SepaIbanSettings::checksEnabled();

        if (!$ibanChecks) {
            $this->closeOpenIbanTasks();
        }

        $members = Member::query()
            ->where('approved', true)
            ->whereIn('status', $activeStatuses)
            ->where('mitgliedsstatus', '<>', \App\MemberType::KREDITOR)
            ->with(['persons', 'type'])
            ->get();

        foreach ($members as $member) {
            if ($ibanChecks && ($member->type?->billable ?? false)) {
                $iban = trim((string) $member->iban);
                if ($iban === '') {
                    $before = MemberTask::query()->where('source_key', 'dq:iban:'.$member->id)->exists();
                    MemberTask::upsertSystem(
                        'dq:iban:'.$member->id,
                        'Fehlende IBAN',
                        $member->id,
                        'Für „'.$this->label($member).'“ ist keine IBAN hinterlegt.',
                        now()->toDateString(),
                        ['check' => 'iban'],
                        'system',
                        true
                    );
                    if (!$before) {
                        $created++;
                    }
                } else {
                    $this->autoResolve('dq:iban:'.$member->id);
                }
            }

            $main = $member->persons->firstWhere('type', 'f')
                ?? $member->persons->firstWhere('type', 'e');
            $email = trim((string) ($main->email ?? ''));
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $before = MemberTask::query()->where('source_key', 'dq:email:'.$member->id)->exists();
                MemberTask::upsertSystem(
                    'dq:email:'.$member->id,
                    'Fehlende/ungültige E-Mail',
                    $member->id,
                    'Hauptkontakt von „'.$this->label($member).'“ hat keine gültige E-Mail.',
                    now()->toDateString(),
                    ['check' => 'email'],
                    'system',
                    true
                );
                if (!$before) {
                    $created++;
                }
            } else {
                $this->autoResolve('dq:email:'.$member->id);
            }

            if (!$main) {
                $before = MemberTask::query()->where('source_key', 'dq:maincontact:'.$member->id)->exists();
                MemberTask::upsertSystem(
                    'dq:maincontact:'.$member->id,
                    'Kein Hauptkontakt',
                    $member->id,
                    'Für „'.$this->label($member).'“ ist kein Hauptkontakt hinterlegt.',
                    now()->toDateString(),
                    ['check' => 'maincontact'],
                    'system',
                    true
                );
                if (!$before) {
                    $created++;
                }
            } else {
                $this->autoResolve('dq:maincontact:'.$member->id);
            }

            if (!empty($member->type?->converts_to_code) && $member->type->converts_after_months !== null && empty($member->eintritt)) {
                $before = MemberTask::query()->where('source_key', 'dq:startup-eintritt:'.$member->id)->exists();
                MemberTask::upsertSystem(
                    'dq:startup-eintritt:'.$member->id,
                    'Mitglied mit automatischem Artwechsel ohne Eintrittsdatum',
                    $member->id,
                    'Für „'.$this->label($member).'“ ('.$member->type->name.') fehlt das Eintrittsdatum – der automatische Wechsel zu „'.\App\MemberType::nameFor($member->type->converts_to_code).'“ kann nicht geplant werden.',
                    now()->toDateString(),
                    ['check' => 'startup_eintritt'],
                    'system',
                    true
                );
                if (!$before) {
                    $created++;
                }
            } else {
                $this->autoResolve('dq:startup-eintritt:'.$member->id);
            }
        }

        // Kündigungen: Aufgabe zur Prüfung ab 30 Tage vor Stichtag
        $upcoming = Member::query()
            ->where('status', 'a')
            ->whereNotNull('kuendigung')
            ->whereDate('kuendigung', '<=', now()->addDays(30))
            ->whereDate('kuendigung', '>=', now()->subDays(14))
            ->get();

        foreach ($upcoming as $member) {
            $before = MemberTask::query()->where('source_key', 'cancel:review:'.$member->id.':'.$member->kuendigung?->format('Y-m-d'))->exists();
            MemberTask::upsertSystem(
                'cancel:review:'.$member->id.':'.optional($member->kuendigung)->format('Y-m-d'),
                'Kündigung bitte prüfen',
                $member->id,
                'Kündigung zum '.optional($member->kuendigung)->format('d.m.Y').' – Statuswechsel bestätigen.',
                optional($member->kuendigung)->toDateString(),
                ['check' => 'cancellation'],
                'cancellation'
            );
            if (!$before) {
                $created++;
            }
        }

        $created += $this->lifecycle->createDueCancellationTasks();

        return [
            'created' => $created,
            'open' => MemberTask::query()->where('status', MemberTask::STATUS_OPEN)->count(),
        ];
    }

    private function closeOpenIbanTasks(): void
    {
        $tasks = MemberTask::query()
            ->where('status', MemberTask::STATUS_OPEN)
            ->where('source_key', 'like', 'dq:iban:%')
            ->get();

        foreach ($tasks as $task) {
            $task->status = MemberTask::STATUS_DONE;
            $task->resolved_at = now();
            $task->meta = array_merge($task->meta ?? [], [
                'auto_resolved' => true,
                'reason' => 'sepa_iban_checks_off',
            ]);
            $task->save();
        }
    }

    private function autoResolve(string $sourceKey): void
    {
        $task = MemberTask::query()
            ->where('source_key', $sourceKey)
            ->where('status', MemberTask::STATUS_OPEN)
            ->first();
        if ($task) {
            $task->status = MemberTask::STATUS_DONE;
            $task->resolved_at = now();
            $task->meta = array_merge($task->meta ?? [], ['auto_resolved' => true]);
            $task->save();
        }
    }

    private function label(Member $member): string
    {
        return $member->display_name ?: ($member->kurzname ?: ('#'.$member->id));
    }
}
