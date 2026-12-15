<?php

namespace App;

use App\Services\UnlayerDesignHelper;
use Illuminate\Database\Eloquent\Model;

class MailTemplate extends Model
{
    protected $fillable = ['name', 'category', 'subject', 'design', 'blocks', 'body'];

    protected function casts(): array
    {
        return [
            'design' => 'array',
            'blocks' => 'array',
        ];
    }

    public function clubDocuments()
    {
        return $this->belongsToMany(ClubDocument::class, 'mail_template_club_document');
    }

    /**
     * Speicherpfade der ausgewählten Club-Dokumente für den Mailanhang.
     *
     * @return array<int, array{path: string, name: string}>
     */
    public function attachmentFiles(): array
    {
        $files = [];
        foreach ($this->clubDocuments as $document) {
            if (!$document->existsOnDisk()) {
                continue;
            }
            $files[] = [
                'path' => $document->filename,
                'name' => $document->original_name ?: $document->title,
            ];
        }

        return $files;
    }

    public function renderedBody(): string
    {
        return (string) ($this->body ?? '');
    }

    /**
     * Unlayer-Design für Editor/Versand – bevorzugt gespeichertes Design, sonst Legacy-Blöcke/HTML.
     *
     * @return array<string, mixed>
     */
    public function resolvedDesign(): array
    {
        if (is_array($this->design) && !empty($this->design['body']['rows'] ?? null)) {
            return $this->design;
        }

        if (is_array($this->blocks) && count($this->blocks) > 0) {
            return UnlayerDesignHelper::fromBlocks($this->blocks);
        }

        if (!empty($this->body)) {
            return UnlayerDesignHelper::fromHtml((string) $this->body);
        }

        return UnlayerDesignHelper::textDesign('');
    }

    public static function categoryLabel(string $category): string
    {
        return match ($category) {
            'mitglied' => 'Mitgliedschaft',
            'rechnung' => 'Rechnung',
            'mahnung' => 'Mahnung',
            'veranstaltung' => 'Veranstaltung',
            'newsletter' => 'Newsletter',
            default => 'Allgemein',
        };
    }
}
