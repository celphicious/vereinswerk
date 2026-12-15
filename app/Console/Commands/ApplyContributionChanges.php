<?php

namespace App\Console\Commands;

use App\Services\ContributionChangeService;
use Illuminate\Console\Command;

class ApplyContributionChanges extends Command
{
    protected $signature = 'members:apply-contribution-changes';

    protected $description = 'Plant fehlende automatische Mitgliedsart-Wechsel und wendet fällige Beitrags-/Mitgliedstyp-Änderungen an';

    public function handle(ContributionChangeService $service): int
    {
        $ensured = $service->ensureAllConversions();
        $count = $service->applyDue();
        $this->info("Automatische Wechsel geprüft/geplant: {$ensured} · Angewendet: {$count}");

        return self::SUCCESS;
    }
}
