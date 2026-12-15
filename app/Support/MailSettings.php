<?php

namespace App\Support;

use App\Setting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;

/**
 * E-Mail-Versand-Einstellungen, die in der Datenbank (settings) statt in der .env liegen.
 *
 * Hintergrund: Im Docker-Betrieb existiert keine beschreibbare .env im Container und `config:cache`
 * verhindert env()-Zugriffe zur Laufzeit. Die Werte aus den Einstellungen überschreiben beim Start
 * (siehe RuntimeMailServiceProvider) die Mail-Konfiguration; fehlen sie, gelten die .env-Werte.
 * Das SMTP-Passwort wird mit APP_KEY verschlüsselt gespeichert (Crypt::encryptString).
 */
class MailSettings
{
    public const MAILERS = ['smtp', 'log', 'sendmail', 'array'];

    private const FIELDS = [
        'mailer' => 'mail_mailer',
        'host' => 'mail_host',
        'port' => 'mail_port',
        'encryption' => 'mail_encryption',
        'username' => 'mail_username',
        'from_address' => 'mail_from_address',
        'from_name' => 'mail_from_name',
    ];

    private const PASSWORD_KEY = 'mail_password_enc';

    /** Gespeicherte Werte (nur vorhandene Einträge, ohne Passwort). */
    public static function stored(): array
    {
        $result = [];
        foreach (self::FIELDS as $field => $key) {
            $value = Setting::value($key);
            if ($value !== null) {
                $result[$field] = $value;
            }
        }

        return $result;
    }

    public static function isStored(): bool
    {
        return Setting::value(self::FIELDS['mailer']) !== null;
    }

    public static function hasPassword(): bool
    {
        return Setting::value(self::PASSWORD_KEY) !== null;
    }

    /** Entschlüsseltes Passwort oder null (fehlt bzw. nicht entschlüsselbar, z. B. nach APP_KEY-Wechsel). */
    public static function password(): ?string
    {
        $enc = Setting::value(self::PASSWORD_KEY);
        if ($enc === null) {
            return null;
        }
        try {
            return Crypt::decryptString($enc);
        } catch (DecryptException) {
            return null;
        }
    }

    /**
     * Werte für Formulare: gespeicherte Einstellungen, sonst die aktuell wirksame Konfiguration.
     *
     * @return array{mailer: string, host: ?string, port: ?string, encryption: string, username: ?string, from_address: ?string, from_name: ?string}
     */
    public static function current(): array
    {
        $stored = self::stored();
        $default = (string) config('mail.default', 'log');
        $smtp = (array) config('mail.mailers.smtp', []);
        $scheme = $smtp['scheme'] ?? null;
        $encryption = $stored['encryption'] ?? ($smtp['encryption'] ?? ($scheme === 'smtps' ? 'ssl' : ''));

        return [
            'mailer' => $stored['mailer'] ?? $default,
            'host' => $stored['host'] ?? ($smtp['host'] ?? null),
            'port' => $stored['port'] ?? (isset($smtp['port']) ? (string) $smtp['port'] : null),
            'encryption' => in_array($encryption, ['tls', 'ssl'], true) ? $encryption : '',
            'username' => $stored['username'] ?? ($smtp['username'] ?? null),
            'from_address' => $stored['from_address'] ?? config('mail.from.address'),
            'from_name' => $stored['from_name'] ?? config('mail.from.name'),
        ];
    }

    /**
     * Speichert die Einstellungen. $password: null = unverändert lassen, '' = löschen.
     *
     * @param array{mailer: string, host?: ?string, port?: ?string, encryption?: ?string, username?: ?string, from_address?: ?string, from_name?: ?string} $data
     */
    public static function save(array $data, ?string $password = null): void
    {
        foreach (self::FIELDS as $field => $key) {
            $value = trim((string) ($data[$field] ?? ''));
            if ($value === '' && ! in_array($field, ['mailer'], true)) {
                Setting::forget($key);
            } else {
                Setting::put($key, $value);
            }
        }

        if ($password !== null) {
            if ($password === '') {
                Setting::forget(self::PASSWORD_KEY);
            } else {
                Setting::put(self::PASSWORD_KEY, Crypt::encryptString($password));
            }
        }

        self::applyStored();

        // Ein dauerhaft laufender Queue-Worker hält die alte Konfiguration im Speicher: sauber neu starten lassen.
        try {
            Artisan::call('queue:restart');
        } catch (\Throwable) {
        }
    }

    /** Übernimmt die gespeicherten Einstellungen in die Laufzeit-Konfiguration (leise, wenn DB/Tabelle fehlt). */
    public static function applyStored(): void
    {
        try {
            $stored = self::stored();
            if (! isset($stored['mailer'])) {
                return;
            }
            self::apply($stored, self::password());
        } catch (\Throwable) {
            // Datenbank noch nicht erreichbar / nicht migriert: .env-Werte bleiben gültig.
        }
    }

    /** Setzt die Mail-Konfiguration aus einem Wertearray (auch für die Testmail ohne Speichern). */
    public static function apply(array $data, ?string $password = null): void
    {
        $mailer = (string) ($data['mailer'] ?? config('mail.default'));
        if (in_array($mailer, self::MAILERS, true)) {
            config(['mail.default' => $mailer]);
        }

        if (($data['host'] ?? '') !== '') {
            $encryption = $data['encryption'] ?? '';
            config([
                'mail.mailers.smtp.transport' => 'smtp',
                'mail.mailers.smtp.host' => $data['host'],
                'mail.mailers.smtp.port' => (int) ($data['port'] ?? 587) ?: 587,
                'mail.mailers.smtp.encryption' => in_array($encryption, ['tls', 'ssl'], true) ? $encryption : null,
                // "scheme" hat Vorrang vor "encryption" (Laravel 11): ssl = implizites TLS (smtps), sonst STARTTLS wenn angeboten
                'mail.mailers.smtp.scheme' => $encryption === 'ssl' ? 'smtps' : 'smtp',
                'mail.mailers.smtp.username' => ($data['username'] ?? '') !== '' ? $data['username'] : null,
                'mail.mailers.smtp.password' => $password !== null && $password !== '' ? $password : null,
                'mail.mailers.smtp.timeout' => 20,
            ]);
        }

        if (($data['from_address'] ?? '') !== '') {
            config(['mail.from.address' => $data['from_address']]);
        }
        if (($data['from_name'] ?? '') !== '') {
            config(['mail.from.name' => $data['from_name']]);
        }

        // bereits erzeugte Mailer verwerfen, damit die neue Konfiguration greift
        try {
            Mail::purge();
        } catch (\Throwable) {
        }
    }
}
