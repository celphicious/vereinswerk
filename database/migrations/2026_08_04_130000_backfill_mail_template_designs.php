<?php

use App\MailTemplate;
use App\Services\UnlayerDesignHelper;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        MailTemplate::query()->orderBy('id')->each(function (MailTemplate $template) {
            if (is_array($template->design) && !empty($template->design['body']['rows'] ?? null)) {
                return;
            }

            if (is_array($template->blocks) && count($template->blocks) > 0) {
                $template->design = UnlayerDesignHelper::fromBlocks($template->blocks);
                $template->save();
                return;
            }

            if (!empty($template->body)) {
                $template->design = UnlayerDesignHelper::fromHtml((string) $template->body);
                $template->save();
            }
        });
    }

    public function down(): void
    {
        // Absichtlich leer: Design-Backfill nicht rückgängig machen.
    }
};
