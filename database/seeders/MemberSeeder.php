<?php

use Illuminate\Database\Seeder;
use Carbon\Carbon;

class MemberSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Demo-Daten mit fiktiven Mitgliedern (keine realen Personen oder Organisationen).
        // status: a = gekündigt, b = ausgeschieden, c = insolvent, d = aktiv, e = passiv, f = (noch) nicht zugewiesen
        // mitgliedsstatus: Mitgliedsart-Code (siehe member_types, Vorlage "allgemein"): ORD, ERM, FOE (Organisation), EHR

        DB::table('members')->insert([
            ['status' => 'f', 'mitgliedsstatus' => 'FOE', 'kurzname' => 'Beispiel','firma'=>'Beispiel Handels GmbH', 'strasse'=>'Beispielweg 5','plz'=>'12345','ort'=>'Musterstadt','mitgliedsnummer'=>'M000001','webseite'=>'https://www.example.org', 'approved' => false, 'kuendigung' => null],
            ['status' => 'a', 'mitgliedsstatus' => 'FOE', 'kurzname' => 'Muster','firma'=>'Muster Werkstatt AG', 'strasse'=>'Hauptstraße 10','plz'=>'12345','ort'=>'Musterstadt','mitgliedsnummer'=>'M000002','webseite'=>'https://www.example.org', 'approved' => true, 'kuendigung' => Carbon::create('2020', '09', '13')],
            ['status' => 'd', 'mitgliedsstatus' => 'FOE', 'kurzname' => 'Demo','firma'=>'Demo Sportfreunde e.V.', 'strasse'=>'Gartenstraße 3','plz'=>'12345','ort'=>'Musterstadt','mitgliedsnummer'=>'M000003','webseite'=>'https://www.example.org', 'approved' => true, 'kuendigung' => null],
        ]);

        DB::table('members')->insert(
            ['status' => 'd', 'mitgliedsstatus' => 'ORD', 'kurzname' => 'ORD_Hans_Beispiel',    'firma'=>null, 'strasse'=>'Lindenallee 7','plz'=>'12345','ort'=>'Musterstadt','mitgliedsnummer'=>'M000004', 'approved' => true, 'eintritt' => Carbon::create('2020', '07', '13')]
        );

        DB::table('members')->insert(
        ['status' => 'd', 'mitgliedsstatus' => 'FOE', 'kurzname' => 'Dachverband','firma'=>"Musterverband e.V.",'mitgliedsnummer'=>'M000005', 'strasse'=>'Verbandsplatz 2','plz'=>'12345','ort'=>'Musterstadt','webseite'=>'https://www.example.org', 'approved' => true],
        );

        // Weitere Personen-Mitglieder (Ermäßigt, Ehrenmitglied)
        DB::table('members')->insert([
            ['status' => 'd', 'mitgliedsstatus' => 'ERM', 'kurzname' => 'ERM_Anna_Probe', 'firma'=>null, 'strasse'=>'Lindenallee 9','plz'=>'12345','ort'=>'Musterstadt','mitgliedsnummer'=>'M000006', 'approved' => true, 'eintritt' => Carbon::create('2021', '02', '01')],
            ['status' => 'd', 'mitgliedsstatus' => 'EHR', 'kurzname' => 'EHR_Karl_Muster', 'firma'=>null, 'strasse'=>'Ehrenweg 1','plz'=>'12345','ort'=>'Musterstadt','mitgliedsnummer'=>'M000007', 'approved' => true, 'eintritt' => Carbon::create('2010', '05', '01')],
        ]);
    }
}
