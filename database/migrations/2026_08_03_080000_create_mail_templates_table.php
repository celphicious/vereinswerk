<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mail_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('category', 40)->default('allgemein');
            $table->string('subject');
            $table->longText('body');
            $table->timestamps();
        });

        DB::table('mail_templates')->insert([
            [
                'name' => 'Willkommen',
                'category' => 'mitglied',
                'subject' => 'Willkommen im Verein',
                'body' => "<p>Sehr geehrte Damen und Herren,</p><p>herzlich willkommen im Verein. Wir freuen uns auf die Zusammenarbeit.</p><p>Mit freundlichen Grüßen<br>Ihr Vereinsteam</p>",
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Jahresbeiträge',
                'category' => 'rechnung',
                'subject' => 'Ihre Beitragsrechnung {{jahr}}',
                'body' => "<p>Sehr geehrte Damen und Herren,</p><p>anbei erhalten Sie Ihre Beitragsrechnung für das Jahr {{jahr}}.</p><p>Bitte überweisen Sie den Betrag unter Angabe der Rechnungsnummer.</p><p>Mit freundlichen Grüßen<br>Ihr Vereinsteam</p>",
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Zahlungserinnerung (Vorlage)',
                'category' => 'mahnung',
                'subject' => 'Zahlungserinnerung zu Ihrer Rechnung',
                'body' => "<p>Sehr geehrte Damen und Herren,</p><p>wir möchten Sie freundlich an die noch offene Rechnung erinnern.</p><p>Mit freundlichen Grüßen<br>Ihr Vereinsteam</p>",
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Newsletter',
                'category' => 'newsletter',
                'subject' => 'Vereins-Newsletter',
                'body' => "<p>Sehr geehrte Damen und Herren,</p><p>anbei unser aktueller Newsletter.</p><p>Mit freundlichen Grüßen<br>Ihr Vereinsteam</p>",
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('mail_templates');
    }
};
