<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePersonsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('persons', function (Blueprint $table) {
            $table->id();
            //typ der Kontaktperson, kann sein:
            /*
             * a - Warenempfänger
             * b - Rechnungsempfänger
             * c - Regulierer
             * d - Debitorkontakt
			 * e - persönlicher Kontakt
			 * f - Hauptkontakt des Unternehmens
             */
            $table->string('type');
            $table->string('kurzname')->nullable();
            $table->integer('memberID');
            $table->string('anrede');
            $table->string('titel')->nullable();
            $table->string('vorname');
            $table->string('nachname');
            $table->string('funktion')->nullable();
            $table->string('strasse')->nullable();
            $table->string('plz')->nullable();
            $table->string('ort')->nullable();
            $table->string('extFirma')->nullable();
            $table->string('kostenstelle')->nullable();
            $table->string('rechnungskennung')->nullable();
            $table->string('kennungstyp')->nullable();
            $table->string('tel')->nullable();
            $table->string('mobil')->nullable();
            $table->string('email');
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
        Schema::dropIfExists('persons');
    }
}
