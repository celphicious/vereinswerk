<?php

namespace App\Console\Commands;

use App\Services\MemberTypePresetService;
use Illuminate\Console\Command;

class ApplyMemberTypePreset extends Command
{
    protected $signature = 'vereinswerk:member-types {preset? : Schlüssel der Vorlage (leer = Liste anzeigen)} {--replace : Vorhandene Mitgliedsarten ersetzen (Typen mit Mitgliedern werden deaktiviert)}';

    protected $description = 'Legt Mitgliedsarten aus einer Vorlage an (allgemein, sportverein, foerderverein, verband, kulturverein)';

    public function handle(MemberTypePresetService $presets): int
    {
        $all = $presets->all();
        $key = $this->argument('preset');

        if (!$key) {
            $this->table(['Schlüssel', 'Name', 'Mitgliedsarten'], collect($all)->map(fn ($p) => [
                $p['key'], $p['name'], collect($p['types'])->pluck('name')->implode(', '),
            ])->all());

            return self::SUCCESS;
        }

        if (!isset($all[$key])) {
            $this->error("Unbekannte Vorlage „{$key}“. Verfügbar: ".implode(', ', array_keys($all)));

            return self::FAILURE;
        }

        $presets->apply($key, (bool) $this->option('replace'));
        $this->info("Vorlage „{$all[$key]['name']}“ angewendet".($this->option('replace') ? ' (ersetzt).' : '.'));

        return self::SUCCESS;
    }
}
