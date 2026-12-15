<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class EditRunningNumbersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
		Schema::table('running_numbers', function (Blueprint $table) {
		    $table->string('value');
			$table->dateTime('lastReset')->nullable;
		});
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
		Schema::table('running_numbers', function($table) {
		        $table->dropColumn('value');
				$table->dropColumn('lastReset');
		    });
    }
}
