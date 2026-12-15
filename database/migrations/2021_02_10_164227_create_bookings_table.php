<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateBookingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
			$table->string("belegNr");
			$table->string("kostenstelle");
			$table->date("belegdatum");
			$table->date("faelligdatum");
			$table->integer("debkredID");
			$table->integer("periode");
			$table->text("buchungstext");
			$table->float("betrag");
			$table->string("sollkonto");
			$table->string("habenkonto");
			$table->string("sachkonto");
			$table->string("waehrung");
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
        Schema::dropIfExists('bookings');
    }
}
