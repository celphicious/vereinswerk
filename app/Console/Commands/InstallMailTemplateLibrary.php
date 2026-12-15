<?php

namespace App\Console\Commands;

use App\MailTemplate;
use App\Services\MailTemplateLibrary;
use Illuminate\Console\Command;

class InstallMailTemplateLibrary extends Command
{
    protected $signature = 'mail-templates:install
        {--update : Vorhandene Vorlagen gleichen Namens überschreiben und alte Beispielvorlagen ersetzen}
        {--dry-run : Nur anzeigen, was passieren würde}';

    protected $description = 'Legt die gestalteten Standard-Mailvorlagen an (bestehende bleiben ohne --update unverändert)';

    public function handle(): int
    {
        $update = (bool) $this->option('update');
        $dry = (bool) $this->option('dry-run');
        $replacedBy = array_flip(MailTemplateLibrary::REPLACES);

        foreach (MailTemplateLibrary::templates() as $template) {
            $name = $template['name'];
            $existing = MailTemplate::where('name', $name)->first();
            $legacyName = $replacedBy[$name] ?? null;
            if (!$existing && $legacyName) {
                $existing = MailTemplate::where('name', $legacyName)->first();
            }

            $data = [
                'name' => $name,
                'category' => $template['category'],
                'subject' => $template['subject'],
                'design' => $template['design'],
                'blocks' => null,
                'body' => $template['body'],
            ];

            if (!$existing) {
                $this->line('<info>neu</info>          '.$name);
                if (!$dry) {
                    MailTemplate::create($data);
                }
                continue;
            }

            if (!$update) {
                $this->line('<comment>übersprungen</comment>  '.$name.' (existiert, --update zum Überschreiben)');
                continue;
            }

            $label = $existing->name !== $name ? 'ersetzt'.'      '.$existing->name.' → '.$name : 'aktualisiert '.$name;
            $this->line('<info>'.$label.'</info>');
            if (!$dry) {
                $existing->update($data);
            }
        }

        return self::SUCCESS;
    }
}
