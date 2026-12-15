<?php

use App\MailTemplate;
use App\Services\UnlayerDesignHelper;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $byName = collect(UnlayerDesignHelper::exampleTemplates())->keyBy('name');

        foreach ($byName as $name => $example) {
            $template = MailTemplate::where('name', $name)->first();
            if (!$template) {
                MailTemplate::create([
                    'name' => $example['name'],
                    'category' => $example['category'],
                    'subject' => $example['subject'],
                    'design' => $example['design'],
                    'blocks' => null,
                    'body' => '',
                ]);
                continue;
            }

            $template->category = $example['category'];
            $template->subject = $example['subject'];
            $template->design = $example['design'];
            $template->blocks = null;
            $template->body = '';
            $template->save();
        }

        // Event-Vorlage anlegen, falls noch nicht vorhanden
        if (!MailTemplate::where('name', 'Event-Einladung')->exists()) {
            $event = $byName->get('Event-Einladung');
            if ($event) {
                MailTemplate::create([
                    'name' => $event['name'],
                    'category' => $event['category'],
                    'subject' => $event['subject'],
                    'design' => $event['design'],
                    'blocks' => null,
                    'body' => '',
                ]);
            }
        }
    }

    public function down(): void
    {
        // Vorlagen-Inhalte nicht zurücksetzen
    }
};
