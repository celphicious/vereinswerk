<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;

/**
 * Legt die gestalteten, neutralen Standard-Mailvorlagen an
 * (Willkommen, Beitragsrechnung, Zahlungserinnerung, Veranstaltungen, Mitgliederversammlung, Newsletter …)
 * und ersetzt die einfachen Beispielvorlagen aus früheren Migrationen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Artisan::call('mail-templates:install', ['--update' => true]);
    }

    public function down(): void
    {
        // Vorlagen bleiben erhalten
    }
};
