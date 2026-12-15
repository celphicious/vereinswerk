<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    /**
     * Liest einen Settings-Wert (Tabelle settings: attribut/wert).
     * Gibt $default zurück, wenn der Eintrag fehlt, leer ist oder die Tabelle noch nicht existiert.
     */
    public static function value(string $attribut, ?string $default = null): ?string
    {
        try {
            $wert = static::where('attribut', $attribut)->value('wert');
        } catch (\Throwable $e) {
            return $default;
        }

        return ($wert === null || trim((string) $wert) === '') ? $default : (string) $wert;
    }

    /** Name des Vereins (Setting club_name) mit neutralem Fallback. */
    public static function clubName(): string
    {
        return static::value('club_name', 'Mein Verein e.V.');
    }

    /** Setzt einen Settings-Wert (legt den Eintrag bei Bedarf an; leere Strings sind erlaubt). */
    public static function put(string $attribut, ?string $wert): void
    {
        $row = static::where('attribut', $attribut)->first() ?? new static();
        $row->attribut = $attribut;
        $row->wert = (string) $wert;
        $row->save();
    }

    /** Entfernt einen Settings-Eintrag. */
    public static function forget(string $attribut): void
    {
        static::where('attribut', $attribut)->delete();
    }
}
