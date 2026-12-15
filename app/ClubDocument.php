<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class ClubDocument extends Model
{
    protected $fillable = [
        'title',
        'category',
        'filename',
        'original_name',
        'mime',
        'size',
        'is_public',
        'is_active',
        'uploaded_by',
    ];

    protected $casts = [
        'is_public' => 'boolean',
        'is_active' => 'boolean',
        'size' => 'integer',
    ];

    public const CATEGORIES = [
        'satzung' => 'Satzung',
        'protokoll' => 'Protokoll',
        'formblatt' => 'Formblatt',
        'sonstiges' => 'Sonstiges',
    ];

    public static function categoryLabel(string $category): string
    {
        return self::CATEGORIES[$category] ?? $category;
    }

    public static function latestActiveByCategory(): array
    {
        $result = [];
        foreach (array_keys(self::CATEGORIES) as $category) {
            $doc = self::query()
                ->where('category', $category)
                ->where('is_active', true)
                ->orderByDesc('id')
                ->first();
            if ($doc) {
                $result[$category] = $doc;
            }
        }

        return $result;
    }

    public function absolutePath(): string
    {
        return Storage::disk('local')->path($this->filename);
    }

    public function existsOnDisk(): bool
    {
        return Storage::disk('local')->exists($this->filename);
    }
}
