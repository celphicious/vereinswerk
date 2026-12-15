<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTypeToAccounts extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
		/*
		possible account types are:
		
		1 - Sollkonto
		2 - Habenkonto
		3 - Kostenstelle Aufwände (Axx)
		4 - Sachkonto (Erlöskonto)
		5 - Kostenstelle Erlöse (Exx)
		6 - Sachkonto (Aufwandskonto)
		
		*/
        Schema::table('accounts', function (Blueprint $table) {
            //
			$table->integer('accountType');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('accounts', function (Blueprint $table) {
        	$table->dropColumn('accountType');
        });
    }
}
