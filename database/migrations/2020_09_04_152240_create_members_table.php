<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMembersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('members', function (Blueprint $table) {
            $table->id();
			//status can be
			/*
			a = gekündigt
			b = ausgeschieden
			c = insolvent
			d = aktiv
			e = passiv (Debitor)
			f = (noch) nicht zugewiesen
			*/
			$table->string('status')->nullable();
			//mitgliedsstatus can be
			/*
			OK = Ordentliches Mitglied <20 Mitarbeiter
			OG = Ordentliches Mitglied =>20 Mitarbeiter
			FM = Fördermitglied
			KO = Kooperationspartner
			HC = Ehrenmitglied
			PM = Persönliches Mitglied
			ST = Student
			SU = Start-Up
			DB = Debitor
			NM = Neumitglied
			KR = Kreditor (hat nur einen Hauptkontakt)
			*/
			$table->string('mitgliedsstatus')->nullable();
			//ist normalerweise nicht approved, wenn Nutzer sich selbst registrieren, bei Registrierung durch Admin: approved
			$table->boolean('approved')->default(false);
			$table->string('kurzname')->nullable();
			$table->string('firma');
			$table->string('strasse');
			$table->string('plz');
			$table->string('ort');
			$table->string('mitgliedsnummer')->nullable();
			$table->string('rechnungsnummer')->nullable();
			$table->string('webseite')->nullable();
			$table->string('hrnummer')->nullable();
			$table->string('ustidnr')->nullable();
            $table->string('bank')->nullable();
            $table->string('iban')->nullable();
            $table->string('bic')->nullable();
            $table->date('eintritt')->nullable();
			$table->date('kuendigung')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('members');
    }
}
