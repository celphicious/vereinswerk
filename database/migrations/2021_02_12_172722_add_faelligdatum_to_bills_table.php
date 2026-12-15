<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddFaelligdatumToBillsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('bills', function (Blueprint $table) {
			$table->date('faelligdatum')->nullable();
			$table->integer('lfdNr')->nullable();
			$table->string('rechnungszeichen')->nullable();
            $table->integer('sollkonto')->nullable();
			$table->integer('habenkonto')->nullable();
			$table->integer('sachkonto')->nullable();
			$table->integer('kostenstelle')->nullable();
			$table->string("waehrung")->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('bills', function (Blueprint $table) {
        	$table->dropColumn('faelligdatum');
        	$table->dropColumn('lfdNr');
        	$table->dropColumn('rechnungszeichen');
        	$table->dropColumn('sollkonto');
        	$table->dropColumn('habenkonto');
        	$table->dropColumn('sachkonto');
        	$table->dropColumn('kostenstelle');
        	$table->dropColumn('waehrung');
			
        });
    }
}
