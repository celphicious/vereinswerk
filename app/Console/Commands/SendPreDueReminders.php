<?php

namespace App\Console\Commands;

use App\Member;
use App\Person;
use App\Services\PreDueReminderService;
use Illuminate\Console\Command;

class SendPreDueReminders extends Command
{
    protected $signature = 'bills:pre-due-reminders {--dry-run : Nur Kandidaten anzeigen}';

    protected $description = 'Sendet Zahlungserinnerungen vor Fälligkeit (ohne Mahnstufe)';

    public function handle(PreDueReminderService $service): int
    {
        $candidates = $service->candidates();
        $this->info('Kandidaten: '.$candidates->count().' (Fenster '.$service->daysBefore().' Tage)');

        if ($this->option('dry-run')) {
            foreach ($candidates as $bill) {
                $this->line('- '.$bill->rechnungszeichen.' fällig '.$bill->faelligdatum);
            }

            return self::SUCCESS;
        }

        $result = $service->sendForBills(
            $candidates,
            fn (Member $member) => $this->resolveBillingContact($member),
            fn (Member $member, ?Person $contact) => $this->resolveContactDisplayName($member, $contact)
        );

        $this->info('Gesendet: '.$result['sent'].' · Übersprungen: '.$result['skipped']);
        foreach ($result['errors'] as $err) {
            $this->warn($err);
        }

        return self::SUCCESS;
    }

    protected function resolveBillingContact(Member $member): ?Person
    {
        return $member->billingContact();
    }

    protected function resolveContactDisplayName(Member $member, ?Person $contact): string
    {
        return $member->display_name ?: (string) ($member->kurzname ?? '');
    }
}
