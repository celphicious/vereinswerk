<?php

namespace App\Console\Commands;

use App\Services\MemberDataQualityService;
use Illuminate\Console\Command;

class RunMemberDataQuality extends Command
{
    protected $signature = 'members:data-quality';

    protected $description = 'Erzeugt Wiedervorlagen für Datenqualität und drohende Kündigungen';

    public function handle(MemberDataQualityService $service): int
    {
        $result = $service->run();
        $this->info('Neue/aktualisierte Aufgaben: '.$result['created'].' · Offen gesamt: '.$result['open']);

        return self::SUCCESS;
    }
}
