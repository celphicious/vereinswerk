<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Leichtgewichtiger Fortschritts-/Log-Speicher für Hintergrund-Jobs (Cache-basiert),
 * damit das Frontend den Stand per Polling abfragen kann. Ersetzt die frühere
 * Kopplung an Laravel Echo/Websockets, die im Frontend nie initialisiert wurde
 * (window.Echo war nie definiert -> "Uncaught ReferenceError: Echo is not defined").
 */
class JobProgress
{
    private const PREFIX = 'job_progress:';

    private const LOG_PREFIX = 'job_log:';

    /** Nach so vielen Minuten ohne Update gilt ein Job als hängengeblieben. */
    public const STALE_MINUTES = 5;

    public static function set(string $key, array $data, int $ttlMinutes = 180): void
    {
        if (!isset($data['updated_at'])) {
            $data['updated_at'] = now()->toIso8601String();
        }
        Cache::put(self::PREFIX.$key, $data, now()->addMinutes($ttlMinutes));
    }

    public static function get(string $key, array $default = []): array
    {
        return Cache::get(self::PREFIX.$key, $default);
    }

    public static function forget(string $key): void
    {
        Cache::forget(self::PREFIX.$key);
    }

    /**
     * Liefert den Fortschritt und markiert zu alte running/queued-Einträge als failed/idle.
     */
    public static function getFresh(string $key, array $default = [], int $staleMinutes = self::STALE_MINUTES): array
    {
        $progress = self::get($key, $default);
        $status = $progress['status'] ?? 'idle';

        if (!in_array($status, ['running', 'queued'], true)) {
            return $progress;
        }

        $updatedAt = $progress['updated_at'] ?? null;
        if (!$updatedAt) {
            // Alte Einträge ohne Timestamp: als hängengeblieben behandeln
            $progress['status'] = 'failed';
            $progress['error'] = $progress['error'] ?? 'Rechnungserstellung hing (kein Zeitstempel) – Sperre zurückgesetzt.';
            $progress['updated_at'] = now()->toIso8601String();
            self::set($key, $progress);

            return $progress;
        }

        try {
            $ageMinutes = (int) \Carbon\Carbon::parse($updatedAt)->diffInMinutes(now());
        } catch (\Throwable $e) {
            $ageMinutes = $staleMinutes + 1;
        }

        if ($ageMinutes >= $staleMinutes) {
            $progress['status'] = 'failed';
            $progress['error'] = $progress['error']
                ?? 'Rechnungserstellung hing seit '.$ageMinutes.' Min. – Sperre automatisch zurückgesetzt.';
            $progress['updated_at'] = now()->toIso8601String();
            self::set($key, $progress);
        }

        return $progress;
    }

    /**
     * Hängt eine Zeile an ein rollierendes Log an (z. B. Backup-Ausgabe).
     */
    public static function appendLog(string $key, string $line, int $max = 500, int $ttlMinutes = 180): void
    {
        $lines = Cache::get(self::LOG_PREFIX.$key, []);
        $lines[] = $line;
        if (count($lines) > $max) {
            $lines = array_slice($lines, -$max);
        }
        Cache::put(self::LOG_PREFIX.$key, $lines, now()->addMinutes($ttlMinutes));
    }

    public static function getLog(string $key): array
    {
        return Cache::get(self::LOG_PREFIX.$key, []);
    }

    public static function clearLog(string $key): void
    {
        Cache::forget(self::LOG_PREFIX.$key);
    }
}
