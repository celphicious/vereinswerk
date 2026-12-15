<?php

namespace App\Support;

use App\Setting;

/**
 * Steuert Batch-Versand und Stundenlimit für den Mailversand (Serienmails).
 * Werte liegen in der settings-Tabelle, damit sie ohne Deploy änderbar sind.
 */
class MailDispatchSettings
{
    public const KEY_BATCH_ENABLED = 'mail_batch_enabled';

    public const KEY_BATCH_SIZE = 'mail_batch_size';

    public const KEY_HOURLY_LIMIT = 'mail_hourly_limit';

    public static function batchEnabled(): bool
    {
        return self::get(self::KEY_BATCH_ENABLED, '0') === '1';
    }

    public static function batchSize(): int
    {
        $size = (int) self::get(self::KEY_BATCH_SIZE, '20');

        return $size > 0 ? $size : 20;
    }

    /**
     * 0 = unbegrenzt.
     */
    public static function hourlyLimit(): int
    {
        return max(0, (int) self::get(self::KEY_HOURLY_LIMIT, '0'));
    }

    public static function update(bool $batchEnabled, int $batchSize, int $hourlyLimit): void
    {
        self::put(self::KEY_BATCH_ENABLED, $batchEnabled ? '1' : '0');
        self::put(self::KEY_BATCH_SIZE, (string) max(1, $batchSize));
        self::put(self::KEY_HOURLY_LIMIT, (string) max(0, $hourlyLimit));
    }

    private static function get(string $key, string $default): string
    {
        $row = Setting::where('attribut', $key)->first();
        if (!$row || trim((string) $row->wert) === '') {
            return $default;
        }

        return (string) $row->wert;
    }

    private static function put(string $key, string $value): void
    {
        $row = Setting::where('attribut', $key)->first();
        if (!$row) {
            $row = new Setting();
            $row->attribut = $key;
        }
        $row->wert = $value;
        $row->save();
    }
}
