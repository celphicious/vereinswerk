<?php

namespace App\Support;

use App\Setting;

/**
 * Schalter für SEPA-Mandatsprüfung und IBAN-Pflicht.
 * Default (kein Setting): Prüfungen an – bisheriges Verhalten.
 */
class SepaIbanSettings
{
    public const KEY = 'sepa_iban_checks';

    public static function checksEnabled(): bool
    {
        $row = Setting::where('attribut', self::KEY)->first();
        if (!$row || trim((string) $row->wert) === '') {
            return true;
        }

        return (string) $row->wert === '1';
    }

    public static function update(bool $enabled): void
    {
        $row = Setting::where('attribut', self::KEY)->first();
        if (!$row) {
            $row = new Setting();
            $row->attribut = self::KEY;
        }
        $row->wert = $enabled ? '1' : '0';
        $row->save();
    }
}
