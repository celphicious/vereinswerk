<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            if (!Schema::hasColumn('members', 'onboarding_checklist')) {
                $table->json('onboarding_checklist')->nullable()->after('newsletter_opt_out');
            }
            if (!Schema::hasColumn('members', 'welcome_mail_sent_at')) {
                $table->timestamp('welcome_mail_sent_at')->nullable()->after('onboarding_checklist');
            }
            if (!Schema::hasColumn('members', 'exit_mail_sent_at')) {
                $table->timestamp('exit_mail_sent_at')->nullable()->after('welcome_mail_sent_at');
            }
        });

        $exists = DB::table('mail_templates')->where('name', 'Austritt')->exists();
        if (!$exists) {
            DB::table('mail_templates')->insert([
                'name' => 'Austritt',
                'category' => 'mitglied',
                'subject' => 'Beendigung Ihrer Mitgliedschaft im Verein',
                'body' => '<p>Sehr geehrte/r {{name}},</p><p>hiermit bestätigen wir die Beendigung der Mitgliedschaft von {{firma}} zum {{kuendigung}}.</p><p>Wir danken für die bisherige Zusammenarbeit.</p><p>Mit freundlichen Grüßen<br>Ihr Vereinsteam</p>',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Willkommen-Vorlage um Platzhalter ergänzen, falls noch die Seed-Defaults stehen
        $welcome = DB::table('mail_templates')->where('name', 'Willkommen')->first();
        if ($welcome && !str_contains((string) $welcome->body, '{{name}}')) {
            DB::table('mail_templates')->where('id', $welcome->id)->update([
                'body' => '<p>Sehr geehrte/r {{name}},</p><p>herzlich willkommen im Verein. Wir freuen uns auf die Zusammenarbeit mit {{firma}}.</p><p>Ihre Stammdaten können Sie jederzeit über diesen persönlichen Link einsehen und Änderungen vorschlagen:<br><a href="{{selbstauskunft_url}}">{{selbstauskunft_url}}</a></p><p>Mit freundlichen Grüßen<br>Ihr Vereinsteam</p>',
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            foreach (['exit_mail_sent_at', 'welcome_mail_sent_at', 'onboarding_checklist'] as $col) {
                if (Schema::hasColumn('members', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
