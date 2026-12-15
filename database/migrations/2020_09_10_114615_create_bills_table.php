<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateBillsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('bills', function (Blueprint $table) {
            $table->id();
            $table->date('rechnungsdatum');
            $table->integer('beitragsjahr')->nullable();
            $table->boolean('bezahlt');
            /*
             * mögliche Rechnungstypen:
             * a - ganzjährige automatische Rechnung
             * b - unterjährige Rechnung
             * c - normale Rechnung (Debitor)
			 * d - normale Rechnung (Kreditor)
             */
            $table->string('rechnungstyp');
            $table->integer('memberID');
            $table->integer('creator')->nullable();
            $table->float('betrag')->nullable();
            $table->string('filePath')->nullable();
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
        Schema::dropIfExists('bills');
    }
}
