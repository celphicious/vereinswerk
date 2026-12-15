<?php

use App\Services\MailBlockRenderer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $renderer = app(MailBlockRenderer::class);

        $examples = [
            'Willkommen' => [
                ['type' => 'text', 'text' => 'Sehr geehrte Damen und Herren,'],
                ['type' => 'text', 'text' => 'herzlich willkommen im Verein. Wir freuen uns auf die Zusammenarbeit.'],
                ['type' => 'spacer', 'height' => 'sm'],
                ['type' => 'text', 'text' => "Mit freundlichen Grüßen\nIhr Vereinsteam"],
            ],
            'Jahresbeiträge' => [
                ['type' => 'text', 'text' => 'Sehr geehrte Damen und Herren,'],
                ['type' => 'text', 'text' => 'anbei erhalten Sie Ihre Beitragsrechnung für das Jahr {{jahr}}.'],
                ['type' => 'text', 'text' => 'Bitte überweisen Sie den Betrag unter Angabe der Rechnungsnummer.'],
                ['type' => 'divider'],
                ['type' => 'text', 'text' => "Mit freundlichen Grüßen\nIhr Vereinsteam"],
            ],
            'Zahlungserinnerung (Vorlage)' => [
                ['type' => 'heading', 'text' => 'Zahlungserinnerung', 'level' => 2],
                ['type' => 'text', 'text' => 'Sehr geehrte Damen und Herren,'],
                ['type' => 'text', 'text' => 'wir möchten Sie freundlich an die noch offene Rechnung erinnern.'],
                ['type' => 'button', 'text' => 'Kontakt aufnehmen', 'url' => 'mailto:kontakt@example.org'],
                ['type' => 'text', 'text' => "Mit freundlichen Grüßen\nIhr Vereinsteam"],
            ],
            'Newsletter' => [
                ['type' => 'heading', 'text' => 'Vereins-Newsletter', 'level' => 1],
                ['type' => 'text', 'text' => 'Sehr geehrte Damen und Herren,'],
                ['type' => 'text', 'text' => 'anbei unser aktueller Newsletter mit Neuigkeiten aus dem Verein.'],
                ['type' => 'divider'],
                ['type' => 'text', 'text' => "Mit freundlichen Grüßen\nIhr Vereinsteam"],
            ],
        ];

        foreach ($examples as $name => $blocks) {
            $row = DB::table('mail_templates')->where('name', $name)->first();
            if (!$row) {
                continue;
            }

            if (!empty($row->blocks)) {
                continue;
            }

            DB::table('mail_templates')->where('id', $row->id)->update([
                'blocks' => json_encode($blocks, JSON_UNESCAPED_UNICODE),
                'body' => $renderer->render($blocks),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('mail_templates')->update(['blocks' => null]);
    }
};
