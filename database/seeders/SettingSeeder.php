<?php

use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        //
        DB::table('settings')->insert([
            ['attribut' => 'mwstsatz', 'wert' => '16'],
            ['attribut' => 'rechnungsnr', 'wert' => '1'],
			['attribut' => 'club_name', 'wert' => 'Musterverein e.V.'],
			['attribut' => 'club_phone', 'wert' => '+49 30 12345-0'],
            ['attribut' => 'club_fax', 'wert' => '+49 30 12345-99'],
			['attribut' => 'club_email', 'wert' => 'kontakt@example.org'],
			['attribut' => 'club_address', 'wert' => 'Musterstraße 1'],
            ['attribut' => 'club_code', 'wert' => '12345 Musterstadt'],
			['attribut' => 'club_website', 'wert' => 'https://www.example.org'],
			['attribut' => 'club_vorstand1', 'wert' => 'Erika Mustermann (Vorsitz)'],
            ['attribut' => 'club_vorstand2', 'wert' => 'Max Mustermann (stellv. Vorsitz)'],
			['attribut' => 'club_vorstand3', 'wert' => 'Maria Beispiel (Kasse)'],
			['attribut' => 'club_vorstand4', 'wert' => 'Peter Beispiel (Schriftführung)'],
            ['attribut' => 'club_vorstand5', 'wert' => ''],
			['attribut' => 'club_gericht', 'wert' => 'Amtsgericht Musterstadt VR 00000'],
			['attribut' => 'club_steuernr', 'wert' => '000/000/00000'],
            ['attribut' => 'club_ustid', 'wert' => 'DE 000000000'],
			['attribut' => 'club_bank', 'wert' => 'Musterbank'],
			['attribut' => 'club_iban', 'wert' => 'DE02 1203 0000 0000 2020 51'],
            ['attribut' => 'club_bic', 'wert' => 'BYLADEM1001'],
			['attribut' => 'bill_note', 'wert' => 'Das ist die Rechnungsanmerkung.'],
			['attribut' => 'billInProgress', 'wert' => '0'],
			['attribut' => 'lastBillCreateYear', 'wert' => '2020'],
			['attribut' => 'MB_lfdNr', 'wert' => '1'],
			['attribut' => 'DB_lfdNr', 'wert' => '1'],
			['attribut' => 'KR_lfdNr', 'wert' => '1'],
        ]);
			
    }
}
