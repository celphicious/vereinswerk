<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Bestehende Installationen (es gibt bereits Benutzer) gelten als eingerichtet: Der Web-Setup-Assistent
 * (/setup) bleibt für sie dauerhaft gesperrt. Frische Installationen ohne Benutzer bleiben offen,
 * bis der Assistent abgeschlossen wurde.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('users')->exists() && ! DB::table('settings')->where('attribut', 'setup_completed_at')->exists()) {
            DB::table('settings')->insert([
                'attribut' => 'setup_completed_at',
                'wert' => now()->toDateTimeString(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('settings')->where('attribut', 'setup_completed_at')->delete();
    }
};
