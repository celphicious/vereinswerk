<?php

use Illuminate\Database\Seeder;
use Carbon\Carbon;

class BillSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::table('bills')->insert([
            ['rechnungsdatum' => Carbon::parse('2020-01-01'), 'bezahlt' => false, 'rechnungstyp' => 'a', 'memberID'=>1, 'payPerson'=>null,'betrag'=>500],
            ['rechnungsdatum' => Carbon::parse('2020-01-01'), 'bezahlt' => false, 'rechnungstyp' => 'a', 'memberID'=>2, 'payPerson'=>null,'betrag'=>350],
            ['rechnungsdatum' => Carbon::parse('2020-01-01'), 'bezahlt' => false, 'rechnungstyp' => 'a', 'memberID'=>3, 'payPerson'=>null, 'betrag'=>200],
            ['rechnungsdatum' => Carbon::parse('2020-01-01'), 'bezahlt' => false, 'rechnungstyp' => 'a', 'memberID'=>4, 'payPerson'=>3, 'betrag'=>100],
            ['rechnungsdatum' => Carbon::parse('2020-01-01'), 'bezahlt' => false, 'rechnungstyp' => 'a', 'memberID'=>5, 'payPerson'=>null, 'betrag'=>50]
        ]);
    }
}
