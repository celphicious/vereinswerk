<?php

namespace App\Support;

use App\Member;
use App\Person;

class MailPlaceholders
{
    /**
     * Platzhalter für Mail-Vorlagen und Mailversand (Betreff + Inhalt).
     * Personenbezogene Werte werden je Einzelmail ersetzt (kein CC).
     *
     * @return array<string, string> Platzhalter => kurze Erklärung
     */
    public static function forDispatch(): array
    {
        return [
            '{{jahr}}' => 'Aktuelles Kalenderjahr (z. B. '.now()->year.')',
            '{{firma}}' => 'Firmenname des Mitglieds',
            '{{firmenname}}' => 'Alias für Firmenname',
            '{{kurzname}}' => 'Kurzname des Mitglieds',
            '{{mitgliedsnummer}}' => 'Mitgliedsnummer',
            '{{anrede}}' => 'Anrede des Empfängers (Herr/Frau)',
            '{{titel}}' => 'Titel des Empfängers (falls vorhanden)',
            '{{vorname}}' => 'Vorname des Empfängers',
            '{{nachname}}' => 'Nachname des Empfängers',
            '{{name}}' => 'Vollständiger Name (Anrede Titel Vorname Nachname)',
            '{{email}}' => 'E-Mail-Adresse des Empfängers',
            '{{funktion}}' => 'Funktion/Position des Empfängers',
            '{{selbstauskunft_url}}' => 'Persönlicher Magic-Link zur Selbstauskunft (nur wenn Option aktiv)',
            '{{kuendigung}}' => 'Kündigungs-/Austrittsdatum (für Austrittsmails)',
        ];
    }

    /**
     * Platzhalter nur für Mahn-/Erinnerungstexte (Rechnungseinstellungen / Offene Posten).
     *
     * @return array<string, string>
     */
    public static function forReminders(): array
    {
        return [
            '{{name}}' => 'Anrede/Name des Empfängers',
            '{{rechnungsnummer}}' => 'Rechnungszeichen',
            '{{rechnungsdatum}}' => 'Rechnungsdatum',
            '{{faelligdatum}}' => 'Fälligkeitsdatum',
            '{{betrag}}' => 'Offener Bruttobetrag',
            '{{tage_ueberfaellig}}' => 'Tage über Fälligkeit',
        ];
    }

    /**
     * Nur globale Platzhalter (ohne Empfänger) – z. B. vor dem Speichern der Versandvorlage.
     */
    public static function applyGlobals(string $text, ?int $year = null): string
    {
        $year ??= (int) now()->year;

        return str_ireplace('{{jahr}}', (string) $year, $text);
    }

    /**
     * @deprecated Alias für applyGlobals – personenbezogene Platzhalter bleiben erhalten.
     */
    public static function applyDispatch(string $text, ?int $year = null): string
    {
        return self::applyGlobals($text, $year);
    }

    /**
     * Ersetzt alle Dispatch-Platzhalter für eine konkrete Empfänger-Mail.
     */
    public static function applyDispatchForRecipient(
        string $text,
        ?Person $person = null,
        ?Member $member = null,
        ?int $year = null
    ): string {
        $text = self::applyGlobals($text, $year);
        $member ??= $person?->member;

        $anrede = trim((string) ($person->anrede ?? ''));
        $titel = trim((string) ($person->titel ?? ''));
        $vorname = trim((string) ($person->vorname ?? ''));
        $nachname = trim((string) ($person->nachname ?? ''));
        $firma = trim((string) ($member ? $member->display_name : ''));
        $fullName = trim(preg_replace('/\s+/', ' ', implode(' ', array_filter([$anrede, $titel, $vorname, $nachname]))));

        $kuendigung = '';
        if ($member && $member->kuendigung) {
            $kuendigung = $member->kuendigung->format('d.m.Y');
        }

        $map = [
            '{{firma}}' => $firma,
            '{{firmenname}}' => $firma,
            '{{kurzname}}' => trim((string) ($member->kurzname ?? '')),
            '{{mitgliedsnummer}}' => trim((string) ($member->mitgliedsnummer ?? '')),
            '{{anrede}}' => $anrede,
            '{{titel}}' => $titel,
            '{{vorname}}' => $vorname,
            '{{nachname}}' => $nachname,
            '{{name}}' => $fullName !== '' ? $fullName : $firma,
            '{{email}}' => trim((string) ($person->email ?? '')),
            '{{funktion}}' => trim((string) ($person->funktion ?? '')),
            '{{kuendigung}}' => $kuendigung,
        ];

        return str_ireplace(array_keys($map), array_values($map), $text);
    }

    /**
     * @param  array<string, mixed>  $design
     * @return array<string, mixed>
     */
    public static function applyDispatchToDesign(array $design, ?int $year = null): array
    {
        $json = json_encode($design, JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            return $design;
        }

        $replaced = self::applyGlobals($json, $year);
        $decoded = json_decode($replaced, true);

        return is_array($decoded) ? $decoded : $design;
    }
}
