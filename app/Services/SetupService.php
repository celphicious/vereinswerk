<?php

namespace App\Services;

use App\Setting;
use App\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Zustand und Hilfsfunktionen des Web-Setup-Assistenten (/setup).
 *
 * Abgeschlossen ist die Einrichtung, sobald das Setting "setup_completed_at" gesetzt ist. Die Migration
 * setzt es für bestehende Installationen (Benutzer vorhanden) automatisch.
 */
class SetupService
{
    public const COMPLETED_KEY = 'setup_completed_at';

    /** Felder des Vereinsschritts (Setting-Schlüssel => Beschriftung) – ohne Name/Kurzname/Untertitel und Vorstand. */
    public const CLUB_TEXT_KEYS = [
        'club_address', 'club_code', 'club_email', 'club_phone', 'club_website', 'club_gericht',
        'club_steuernr', 'club_ustid', 'club_bank', 'club_iban', 'club_bic',
    ];

    public const BOARD_KEYS = ['club_vorstand1', 'club_vorstand2', 'club_vorstand3', 'club_vorstand4', 'club_vorstand5'];

    public function isCompleted(): bool
    {
        try {
            return Setting::value(self::COMPLETED_KEY) !== null;
        } catch (\Throwable) {
            return false;
        }
    }

    public function markCompleted(): void
    {
        Setting::put(self::COMPLETED_KEY, now()->toDateTimeString());
    }

    /** Gibt es Benutzerkonten? (false auch, wenn die Tabelle noch nicht existiert.) */
    public function hasUsers(?int $exceptId = null): bool
    {
        try {
            return User::query()->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))->exists();
        } catch (\Throwable) {
            return false;
        }
    }

    public function tokenConfigured(): bool
    {
        return is_string(config('setup.token')) && strlen((string) config('setup.token')) >= 16;
    }

    public function tokenValid(mixed $given): bool
    {
        return $this->tokenConfigured() && is_string($given) && $given !== '' && hash_equals((string) config('setup.token'), $given);
    }

    /**
     * Systemcheck für den Willkommensschritt.
     *
     * @return array<int, array{key: string, label: string, ok: bool, blocking: bool, hint: string}>
     */
    public function checks(): array
    {
        $checks = [];

        $dbOk = true;
        $dbHint = 'Verbindung zur Datenbank steht.';
        try {
            DB::connection()->getPdo();
        } catch (\Throwable $e) {
            $dbOk = false;
            $dbHint = 'Die Datenbank ist nicht erreichbar. Bitte DB_HOST, DB_DATABASE, DB_USERNAME und DB_PASSWORD in der .env prüfen ('.str(class_basename($e))->limit(40).').';
        }
        $checks[] = ['key' => 'db', 'label' => 'Datenbank erreichbar', 'ok' => $dbOk, 'blocking' => true, 'hint' => $dbHint];

        $pending = [];
        $migOk = false;
        $migHint = 'Die Migrationen konnten nicht geprüft werden, weil die Datenbank nicht erreichbar ist.';
        if ($dbOk) {
            try {
                $pending = $this->pendingMigrations();
                $migOk = $pending === [];
                $migHint = $migOk
                    ? 'Alle Datenbank-Migrationen sind eingespielt.'
                    : count($pending).' Migration(en) fehlen noch. Bitte `php artisan migrate --force` ausführen (bzw. den Container neu starten).';
            } catch (\Throwable) {
                $migHint = 'Die Migrationen sind noch nicht ausgeführt. Bitte `php artisan migrate --force` ausführen.';
            }
        }
        $checks[] = ['key' => 'migrations', 'label' => 'Migrationen aktuell', 'ok' => $migOk, 'blocking' => true, 'hint' => $migHint];

        $unwritable = array_values(array_filter([
            storage_path('app'), storage_path('framework'), storage_path('logs'), base_path('bootstrap/cache'),
        ], fn ($dir) => ! is_dir($dir) || ! is_writable($dir)));
        $checks[] = [
            'key' => 'storage',
            'label' => 'Speicherordner beschreibbar',
            'ok' => $unwritable === [],
            'blocking' => true,
            'hint' => $unwritable === []
                ? 'storage/ und bootstrap/cache sind beschreibbar.'
                : 'Nicht beschreibbar: '.implode(', ', array_map(fn ($d) => str_replace(base_path().'/', '', $d), $unwritable)).'. Bitte Besitzer/Rechte setzen (z. B. chown -R www-data storage bootstrap/cache).',
        ];

        $linked = file_exists(public_path('storage'));
        $checks[] = [
            'key' => 'storage_link',
            'label' => 'Uploads erreichbar (storage:link)',
            'ok' => $linked,
            'blocking' => false,
            'hint' => $linked
                ? 'Hochgeladene Dateien (z. B. das Logo) werden ausgeliefert.'
                : 'Der Link public/storage fehlt. Logo und Uploads werden erst nach `php artisan storage:link` angezeigt (im Docker-Betrieb liefert der Webserver sie direkt aus).',
        ];

        return $checks;
    }

    public function checksPass(?array $checks = null): bool
    {
        foreach ($checks ?? $this->checks() as $check) {
            if ($check['blocking'] && ! $check['ok']) {
                return false;
            }
        }

        return true;
    }

    /** @return array<int, string> Namen noch nicht ausgeführter Migrationen */
    public function pendingMigrations(): array
    {
        $migrator = app('migrator');
        $repository = $migrator->getRepository();
        if (! $repository->repositoryExists()) {
            throw new \RuntimeException('migrations table missing');
        }
        $files = $migrator->getMigrationFiles(array_merge([database_path('migrations')], $migrator->paths()));

        return array_values(array_diff(array_keys($files), $repository->getRan()));
    }

    /** Alle Einstellungen des Vereinsschritts aus der DB (leer, wenn nicht vorhanden). */
    public function clubValues(): array
    {
        $values = [
            'club_name' => Setting::value('club_name', ''),
            'club_short_name' => Setting::value('club_short_name', ''),
            'club_tagline' => Setting::value('club_tagline', ''),
        ];
        foreach (self::CLUB_TEXT_KEYS as $key) {
            $values[$key] = Setting::value($key, '');
        }
        $board = [];
        foreach (self::BOARD_KEYS as $key) {
            $v = Setting::value($key, '');
            if ($v !== '') {
                $board[] = $v;
            }
        }
        $values['board'] = $board;

        return $values;
    }

    /** @param array<string, mixed> $data validierte Eingaben (siehe SetupController::validateClub) */
    public function saveClub(array $data, BrandingService $branding): void
    {
        $branding->saveTexts([
            'club_name' => $data['club_name'] ?? '',
            'club_short_name' => $data['club_short_name'] ?? '',
            'club_tagline' => $data['club_tagline'] ?? '',
        ]);

        foreach (self::CLUB_TEXT_KEYS as $key) {
            Setting::put($key, trim((string) ($data[$key] ?? '')));
        }

        $board = array_values(array_filter(array_map('trim', (array) ($data['board'] ?? [])), fn ($v) => $v !== ''));
        foreach (self::BOARD_KEYS as $i => $key) {
            Setting::put($key, $board[$i] ?? '');
        }
    }

    /** Normalisiert eine IBAN (Großbuchstaben, ohne Leerzeichen) oder null, wenn sie ungültig ist. */
    public static function normalizeIban(?string $iban): ?string
    {
        $iban = strtoupper(preg_replace('/\s+/', '', (string) $iban));
        if (! preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{10,30}$/', $iban)) {
            return null;
        }
        $rearranged = substr($iban, 4).substr($iban, 0, 4);
        $numeric = '';
        foreach (str_split($rearranged) as $char) {
            $numeric .= ctype_alpha($char) ? (string) (ord($char) - 55) : $char;
        }
        $mod = 0;
        foreach (str_split($numeric, 7) as $chunk) {
            $mod = (int) ($mod.$chunk) % 97;
        }

        return $mod === 1 ? $iban : null;
    }

    public static function formatIban(string $iban): string
    {
        return trim(chunk_split($iban, 4, ' '));
    }
}
