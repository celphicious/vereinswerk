<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddEinvoiceFieldsToPersons extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('persons', function (Blueprint $table) {
            $table->string('einvoice1')->nullable();
			$table->string('einvoice2')->nullable();
			$table->string('einvoice3')->nullable();
			$table->string('einvoice4')->nullable();
			$table->string('einvoice5')->nullable();
			$table->string('einvoice6')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('persons', function (Blueprint $table) {
            $table->dropColumn(['einvoice1', 'einvoice2', 'einvoice3', 'einvoice4', 'einvoice5', 'einvoice6']);
        });
    }
}
