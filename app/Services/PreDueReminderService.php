<?php

namespace App\Services;

use App\Bill;
use App\BillAuditLog;
use App\Mail\Newsletter;
use App\Setting;
use App\Support\MailReportSettings;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Throwable;

class PreDueReminderService
{
    public function daysBefore(): int
    {
        $row = Setting::where('attribut', 'zahlungserinnerung_tage_vorher')->first();

        return max(1, (int) ($row->wert ?? 7));
    }

    /**
     * Offene Rechnungen, die bald fällig sind und noch keine Vorab-Erinnerung haben.
     *
     * @return Collection<int, Bill>
     */
    public function candidates(?int $limit = null): Collection
    {
        $days = $this->daysBefore();
        $from = now()->startOfDay();
        $to = now()->copy()->addDays($days)->endOfDay();

        $q = Bill::query()
            ->openItems()
            ->with('payMember.persons')
            ->whereNotNull('faelligdatum')
            ->whereDate('faelligdatum', '>=', $from)
            ->whereDate('faelligdatum', '<=', $to)
            ->whereNull('vorab_erinnerung_am')
            ->where(function ($query) {
                $query->whereNull('mahnstufe')->orWhere('mahnstufe', 0);
            })
            ->orderBy('faelligdatum');

        if ($limit) {
            $q->limit($limit);
        }

        return $q->get();
    }

    /**
     * @return array{sent: int, skipped: int, errors: array<int, string>}
     */
    public function sendForBills(iterable $bills, callable $resolveContact, callable $resolveName): array
    {
        if (MailReportSettings::testModeEnabled()) {
            return ['sent' => 0, 'skipped' => 0, 'errors' => ['E-Mail-Testmodus aktiv']];
        }

        $subjectTpl = Setting::where('attribut', 'zahlungserinnerung_betreff')->first();
        $textTpl = Setting::where('attribut', 'zahlungserinnerung_text')->first();
        if (empty($subjectTpl) || empty($textTpl)) {
            return ['sent' => 0, 'skipped' => 0, 'errors' => ['Vorlage für Vorfälligkeits-Erinnerung fehlt']];
        }

        $sent = 0;
        $skipped = 0;
        $errors = [];

        foreach ($bills as $bill) {
            /** @var Bill $bill */
            $member = $bill->payMember;
            if (!$member) {
                $skipped++;
                continue;
            }
            $contact = $resolveContact($member);
            if (empty($contact) || empty($contact->email)) {
                $skipped++;
                $errors[] = 'Rechnung '.$bill->rechnungszeichen.': kein Empfänger';
                continue;
            }

            $placeholders = [
                '{{name}}' => $resolveName($member, $contact),
                '{{rechnungsnummer}}' => (string) $bill->rechnungszeichen,
                '{{rechnungsdatum}}' => Carbon::parse($bill->rechnungsdatumintern)->format('d.m.Y'),
                '{{faelligdatum}}' => Carbon::parse($bill->faelligdatum)->format('d.m.Y'),
                '{{betrag}}' => number_format($bill->bruttoBetrag(), 2, ',', '.').' €',
                '{{tage_ueberfaellig}}' => '0',
            ];

            $subject = strtr($subjectTpl->wert, $placeholders);
            $escaped = array_map(fn ($v) => e($v), $placeholders);
            $body = strtr(nl2br(e($textTpl->wert)), $escaped);

            $files = [];
            if (!empty($bill->filePath) && Storage::disk('invoices')->exists($bill->filePath)) {
                $files[] = 'invoices/'.$bill->filePath;
            }

            try {
                Mail::to($contact->email)->send(new Newsletter($body, $subject, $files));
                $bill->vorab_erinnerung_am = now()->toDateString();
                $bill->save();
                BillAuditLog::record($bill->id, 'pre_due_reminder_sent', [
                    'recipient' => $contact->email,
                    'faelligdatum' => (string) $bill->faelligdatum,
                ]);
                $sent++;
            } catch (Throwable $e) {
                $skipped++;
                $errors[] = 'Rechnung '.$bill->rechnungszeichen.': '.$e->getMessage();
            }
        }

        return compact('sent', 'skipped', 'errors');
    }
}
