<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->unsignedTinyInteger('mahnstufe')->default(0)->after('bezahlt');
            $table->date('letzte_mahnung_am')->nullable()->after('mahnstufe');
            $table->date('bezahlt_am')->nullable()->after('letzte_mahnung_am');
        });
    }

    public function down(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->dropColumn(['mahnstufe', 'letzte_mahnung_am', 'bezahlt_am']);
        });
    }
};
