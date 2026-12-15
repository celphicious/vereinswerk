<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    protected array $defaults = [
        'mahnung_stufe1_betreff' => 'Zahlungserinnerung zu Rechnung {{rechnungsnummer}}',
        'mahnung_stufe1_text' => "Sehr geehrte Damen und Herren,\n\nwir möchten Sie freundlich daran erinnern, dass die Rechnung {{rechnungsnummer}} vom {{rechnungsdatum}} über {{betrag}} noch offen ist. Das Fälligkeitsdatum war der {{faelligdatum}}.\n\nFalls Sie den Betrag bereits beglichen haben, betrachten Sie dieses Schreiben bitte als gegenstandslos.\n\nMit freundlichen Grüßen\nIhr Vereinsteam",

        'mahnung_stufe2_betreff' => '1. Mahnung zu Rechnung {{rechnungsnummer}}',
        'mahnung_stufe2_text' => "Sehr geehrte Damen und Herren,\n\nleider konnten wir bisher keinen Zahlungseingang zur Rechnung {{rechnungsnummer}} vom {{rechnungsdatum}} über {{betrag}} feststellen. Die Rechnung ist seit {{tage_ueberfaellig}} Tagen überfällig (Fälligkeit war der {{faelligdatum}}).\n\nWir bitten Sie, den offenen Betrag innerhalb von 7 Tagen zu begleichen.\n\nMit freundlichen Grüßen\nIhr Vereinsteam",

        'mahnung_stufe3_betreff' => '2. Mahnung (letzte Mahnung) zu Rechnung {{rechnungsnummer}}',
        'mahnung_stufe3_text' => "Sehr geehrte Damen und Herren,\n\ntrotz vorheriger Erinnerung ist die Rechnung {{rechnungsnummer}} vom {{rechnungsdatum}} über {{betrag}} weiterhin offen ({{tage_ueberfaellig}} Tage überfällig, Fälligkeit war der {{faelligdatum}}).\n\nWir bitten Sie letztmalig, den Betrag innerhalb von 7 Tagen zu überweisen. Sollte der Zahlungseingang bis dahin nicht erfolgen, behalten wir uns weitere Schritte vor.\n\nMit freundlichen Grüßen\nIhr Vereinsteam",
    ];

    public function up(): void
    {
        foreach ($this->defaults as $attribut => $wert) {
            $exists = DB::table('settings')->where('attribut', $attribut)->exists();
            if (!$exists) {
                DB::table('settings')->insert(['attribut' => $attribut, 'wert' => $wert]);
            }
        }
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('attribut', array_keys($this->defaults))->delete();
    }
};
