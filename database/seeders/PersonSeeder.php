<?php

use Illuminate\Database\Seeder;

class PersonSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        //typ der Kontaktperson, kann sein:
        /*
         * a - Mailempfänger
         * b - Rechnungsempfänger
         * c - Regulierer
         * d - Debitorkontakt
         * e - persönlicher Kontakt

        $table->string('type');
        $table->string('kurzname');
        $table->id('memberID');
        $table->string('anrede');
        $table->string('titel');
        $table->string('vorname');
        $table->string('nachname');
        $table->string('funktion');
        $table->string('strasse');
        $table->string('plz');
        $table->string('ort');
        $table->string('banfnr');
        $table->string('referenz');
        $table->string('tel');
        $table->string('mobil');
        $table->string('email');
        $table->string('bank');
        $table->string('iban');
        $table->string('bic');
        $table->timestamps();*/
        // Fiktive Demo-Kontakte (example.org, Telefonnummern im Beispielbereich).
        DB::table('persons')->insert([
            ['type' => 'f', 'memberID' => '2', 'anrede'=>'Frau', 'titel'=>'Dr.', 'vorname'=>'Erika', 'nachname'=>'Mustermann',
                'funktion'=>'Vorstand', 'email'=>'erika.mustermann@example.org', 'strasse'=>'Hauptstraße 10', 'plz'=>'12345', 'ort'=>'Musterstadt', 'rechnungskennung'=>null, 'kennungstyp'=>null],
            ['type' => 'b', 'memberID' => '2', 'anrede'=>'Herr', 'titel'=>'', 'vorname'=>'Max', 'nachname'=>'Mustermann',
                'funktion'=>'Buchhaltung', 'email'=>'max.mustermann@example.org', 'strasse'=>'Hauptstraße 10', 'plz'=>'12345', 'ort'=>'Musterstadt', 'rechnungskennung'=>'ref test', 'kennungstyp'=>'referenz'],

            ['type' => 'c', 'memberID' => '2', 'anrede'=>'Herr', 'titel'=>'', 'vorname'=>'Paul', 'nachname'=>'Probe',
                'funktion'=>'Ansprechpartner', 'email'=>'paul.probe@example.org', 'strasse'=>'Hauptstraße 10', 'plz'=>'12345', 'ort'=>'Musterstadt', 'rechnungskennung'=>'ref test regulierer', 'kennungstyp'=>'referenz']],
            );

        // Personen-Mitglieder (Anzeigename = Name der Person, strasse/plz/ort wie beim Mitglied)
        DB::table('persons')->insert([
            ['type' => 'e', 'memberID' => '4', 'anrede'=>'Herr', 'vorname'=>'Hans', 'nachname'=>'Beispiel',
                'funktion'=>'Mitglied', 'email'=>'hans.beispiel@example.org','mobil'=>'0170 0000000', 'geburtsdatum'=>'1980-04-12',
                'strasse'=>'Lindenallee 7', 'plz'=>'12345', 'ort'=>'Musterstadt', 'titel'=>null, 'tel'=>null],
            ['type' => 'e', 'memberID' => '6', 'anrede'=>'Frau', 'vorname'=>'Anna', 'nachname'=>'Probe',
                'funktion'=>'Studentin', 'email'=>'anna.probe@example.org', 'geburtsdatum'=>'2001-09-30',
                'strasse'=>'Lindenallee 9', 'plz'=>'12345', 'ort'=>'Musterstadt', 'titel'=>null, 'tel'=>null, 'mobil'=>null],
            ['type' => 'e', 'memberID' => '7', 'anrede'=>'Herr', 'titel'=>'Dr.', 'vorname'=>'Karl', 'nachname'=>'Muster',
                'funktion'=>'Ehrenvorsitzender', 'email'=>'karl.muster@example.org', 'geburtsdatum'=>'1950-01-15',
                'strasse'=>'Ehrenweg 1', 'plz'=>'12345', 'ort'=>'Musterstadt', 'tel'=>null, 'mobil'=>null],
            ]);

        DB::table('persons')->insert([
            ['type' => 'f', 'memberID' => '3', 'anrede'=>'Herr', 'vorname'=>'Frank', 'nachname'=>'Beispiel',
                'funktion'=>'Vorsitzender', 'email'=>'frank.beispiel@example.org', 'strasse'=>'Gartenstraße 3', 'plz'=>'12345', 'ort'=>'Musterstadt'],
            ['type' => 'f', 'memberID' => '5', 'anrede'=>'Frau', 'vorname'=>'Lisa', 'nachname'=>'Muster',
                'funktion'=>'Geschäftsführung', 'email'=>'lisa.muster@example.org', 'strasse'=>'Verbandsplatz 2', 'plz'=>'12345', 'ort'=>'Musterstadt']
        ]);

        DB::table('persons')->insert([
            ['type' => 'f', 'memberID' => '1', 'anrede'=>'Herr', 'vorname'=>'Christian', 'nachname'=>'Probe',
                'funktion'=>'Ansprechpartner', 'email'=>'christian.probe@example.org','tel'=>'030 12345-562', 'strasse'=>'Beispielweg 5', 'plz'=>'12345', 'ort'=>'Musterstadt', 'rechnungskennung'=>'', 'kennungstyp'=>''],
            ['type' => 'b', 'memberID' => '1', 'anrede'=>'Frau', 'vorname'=>'Franziska', 'nachname'=>'Beispiel',
                'funktion'=>'Buchhaltung', 'email'=>'franziska.beispiel@example.org','tel'=>'030 12345-385', 'strasse'=>'Beispielweg 5', 'plz'=>'12345', 'ort'=>'Musterstadt', 'rechnungskennung'=>'banf test', 'kennungstyp'=>'banf'],
        ]);

        DB::table('persons')->insert([
            ['type' => 'c', 'memberID' => '1', 'anrede'=>'Herr', 'vorname'=>'Thomas', 'nachname'=>'Muster',
                'funktion'=>'Zahler', 'email'=>'thomas.muster@example.org','mobil'=>'0170 1111111', 'strasse'=>'Beispielweg 5', 'plz'=>'12345', 'ort'=>'Musterstadt'],
        ]);

    }
}
