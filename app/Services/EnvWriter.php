<?php

namespace App\Services;

class EnvWriter
{
    /**
     * Update or append keys in the application .env file.
     *
     * @param  array<string, string|null>  $values
     */
    public function setMany(array $values): void
    {
        $path = base_path('.env');
        if (! is_file($path)) {
            throw new \RuntimeException('.env fehlt unter '.$path);
        }
        if (! is_writable($path)) {
            throw new \RuntimeException('.env ist nicht beschreibbar (Owner/Permissions prüfen): '.$path);
        }

        $content = file_get_contents($path);
        if ($content === false) {
            throw new \RuntimeException('.env konnte nicht gelesen werden.');
        }

        foreach ($values as $key => $value) {
            $content = $this->upsert($content, $key, $value);
        }

        if (file_put_contents($path, $content) === false) {
            throw new \RuntimeException('.env konnte nicht geschrieben werden.');
        }
    }

    protected function upsert(string $content, string $key, ?string $value): string
    {
        $formatted = $this->formatValue($value);
        $line = $key.'='.$formatted;
        $pattern = '/^'.preg_quote($key, '/').'=.*/m';

        if (preg_match($pattern, $content)) {
            return preg_replace($pattern, $line, $content, 1) ?? $content;
        }

        return rtrim($content)."\n".$line."\n";
    }

    protected function formatValue(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if (preg_match('/\s|#|"|\'/', $value)) {
            return '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], $value).'"';
        }

        return $value;
    }
}
