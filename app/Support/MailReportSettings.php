<?php

namespace App\Support;

use App\InvoiceReportRecipient;
use App\Setting;
use Illuminate\Support\Collection;

/**
 * E-Mail-Testmodus und Statusbericht-Versand (Empfänger unter Admin-Einstellungen).
 */
class MailReportSettings
{
    public const KEY_TEST_MODE = 'mail_test_mode';

    public const KEY_REPORT_SCOPE = 'mail_status_report_scope';

    public const SCOPE_NONE = 'none';

    public const SCOPE_INVOICES = 'invoices';

    public const SCOPE_ALL = 'all';

    public static function testModeEnabled(): bool
    {
        return self::get(self::KEY_TEST_MODE, '0') === '1';
    }

    /**
     * none | invoices | all
     */
    public static function reportScope(): string
    {
        $scope = self::get(self::KEY_REPORT_SCOPE, self::SCOPE_INVOICES);

        return in_array($scope, [self::SCOPE_NONE, self::SCOPE_INVOICES, self::SCOPE_ALL], true)
            ? $scope
            : self::SCOPE_INVOICES;
    }

    /**
     * Ob nach einem Serienversand ein Statusbericht versendet werden soll.
     */
    public static function shouldSendReport(bool $withBills): bool
    {
        return match (self::reportScope()) {
            self::SCOPE_ALL => true,
            self::SCOPE_INVOICES => $withBills,
            default => false,
        };
    }

    public static function update(bool $testMode, string $scope): void
    {
        if (! in_array($scope, [self::SCOPE_NONE, self::SCOPE_INVOICES, self::SCOPE_ALL], true)) {
            $scope = self::SCOPE_INVOICES;
        }

        self::put(self::KEY_TEST_MODE, $testMode ? '1' : '0');
        self::put(self::KEY_REPORT_SCOPE, $scope);
    }

    /**
     * @return Collection<int, InvoiceReportRecipient>
     */
    public static function recipients(): Collection
    {
        return InvoiceReportRecipient::orderBy('id')->get();
    }

    /**
     * @param  array<int, string|null>  $emails
     * @param  array<int, string|null>  $names
     */
    public static function syncRecipients(array $emails, array $names): void
    {
        InvoiceReportRecipient::query()->delete();

        foreach ($emails as $i => $email) {
            $email = trim((string) $email);
            if ($email === '') {
                continue;
            }
            InvoiceReportRecipient::create([
                'email' => $email,
                'name' => isset($names[$i]) ? trim((string) $names[$i]) : null,
            ]);
        }
    }

    private static function get(string $key, string $default): string
    {
        $row = Setting::where('attribut', $key)->first();
        if (! $row || trim((string) $row->wert) === '') {
            return $default;
        }

        return (string) $row->wert;
    }

    private static function put(string $key, string $value): void
    {
        $row = Setting::where('attribut', $key)->first();
        if (! $row) {
            $row = new Setting();
            $row->attribut = $key;
        }
        $row->wert = $value;
        $row->save();
    }
}
