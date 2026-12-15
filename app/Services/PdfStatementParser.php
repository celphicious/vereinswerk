<?php

namespace App\Services;

use Carbon\Carbon;
use Smalot\PdfParser\Parser;

/**
 * Heuristic parser for German bank statement PDFs (Musterauszüge).
 * Prefers false negatives over inventing transactions from layout noise.
 *
 * Supports:
 * - date + amount on same line
 * - date on one line, description, amount on later line (Uni Köln Muster)
 * - short dates dd.mm.yy, amounts with +/− suffix, unicode minus, H/S
 */
class PdfStatementParser
{
    private const DATE_PATTERN = '/\b(?<date>\d{2}\.\d{2}\.(?:\d{4}|\d{2}))\b/';

    /** Amount at end of line, optional sign/suffix. */
    private const AMOUNT_PATTERN = '/(?<sign>[\+\-\x{2212}\x{00AD}\x{0c}])?\s*(?<amount>\d{1,3}(?:\.\d{3})*,\d{2}|\d+,\d{2})\s*(?<suffix>[\+\-\x{2212}]|[SH])?(?:\s*(?:EUR|€))?\s*$/iu';

    private const IBAN_PATTERN = '/\bDE\d{2}[\s]?\d{4}[\s]?\d{4}[\s]?\d{4}[\s]?\d{4}[\s]?\d{2}\b/i';

    private const NOISE_PATTERN = '/^(?:'
        .'kontoauszug|umsatzanzeige|kontoumsätze|kontoumsaetze|seite\s+\d|'
        .'alter\s+kontostand|neuer\s+kontostand|kontostand|saldo|anfangssaldo|endsaldo|'
        .'summe|gesamt|iban|bic|blz|kontonummer|kundennummer|filiale|'
        .'wir\s+machen|\w+bank\b|\w+kasse\b|deutsche\s+bank|muster\s+bank|'
        .'datum\s+(?:erläuterung|verwendungszweck|buchung)|buchungstag|wertstellung|valuta|'
        .'verwendungszweck|betrag|privatgirokonto|ihre\s+ansprechpartnerin|'
        .'umsatzsteuer|steueridentifikationsnummer|gläubiger|glaeubiger|kontoinhaber'
        .')/iu';

    /**
     * @return array<int, array<string, mixed>>
     */
    public function parse(string $absolutePath): array
    {
        if (!is_readable($absolutePath)) {
            return [];
        }

        $parser = new Parser();
        $pdf = $parser->parseFile($absolutePath);
        $text = $pdf->getText();
        if (trim($text) === '') {
            return [];
        }

        // PDF extractors sometimes map unicode minus to form-feed
        $text = str_replace(["\x0c", "\u{2212}", "\u{00AD}"], '-', $text);

        $lines = $this->normalizeLines($text);
        $blocks = $this->groupTransactionBlocks($lines);

        $rows = [];
        foreach ($blocks as $block) {
            $row = $this->parseBlock($block);
            if ($row !== null) {
                $rows[] = $row;
            }
        }

        return $rows;
    }

    /**
     * @return array<int, string>
     */
    protected function normalizeLines(string $text): array
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = preg_replace('/[ \t]+/u', ' ', $text) ?? $text;

        $lines = explode("\n", $text);
        $normalized = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || mb_strlen($line) < 2) {
                continue;
            }
            if ($this->isNoiseLine($line)) {
                continue;
            }
            $normalized[] = $line;
        }

        return $normalized;
    }

    protected function isNoiseLine(string $line): bool
    {
        if (preg_match(self::NOISE_PATTERN, $line)) {
            return true;
        }

        if (preg_match('/^(?:seite\s*)?\d+\s*(?:\/|von)\s*\d+$/iu', $line)) {
            return true;
        }

        if (preg_match('/^(?:IBAN|BIC)\s*[:]?/iu', $line)) {
            return true;
        }

        // Pure page number
        if (preg_match('/^\d{1,3}$/', $line)) {
            return true;
        }

        return false;
    }

    /**
     * Start a block on a booking-date line; collect until the next booking-date line.
     *
     * @param  array<int, string>  $lines
     * @return array<int, array<int, string>>
     */
    protected function groupTransactionBlocks(array $lines): array
    {
        $blocks = [];
        $current = [];

        foreach ($lines as $line) {
            if ($this->isBookingDateStartLine($line)) {
                if ($current !== []) {
                    $blocks[] = $current;
                }
                $current = [$line];
                continue;
            }

            if ($current !== []) {
                $current[] = $line;
            }
        }

        if ($current !== []) {
            $blocks[] = $current;
        }

        return $blocks;
    }

    /**
     * A line that starts a booking: contains a date and is not only a balance row.
     */
    protected function isBookingDateStartLine(string $line): bool
    {
        if ($this->isNoiseLine($line)) {
            return false;
        }

        // Value-date-only lines like "(29.11.14)" are continuation, not starts
        if (preg_match('/^\(\d{2}\.\d{2}\.(?:\d{4}|\d{2})\)$/', $line)) {
            return false;
        }

        if (!preg_match(self::DATE_PATTERN, $line)) {
            return false;
        }

        // Skip lines that are only "Kontostand am …" (may slip past noise if spacing odd)
        if (preg_match('/kontostand/iu', $line)) {
            return false;
        }

        // Prefer lines where the date is at the start (typical statements)
        if (!preg_match('/^\d{2}\.\d{2}\.(?:\d{4}|\d{2})\b/', $line)) {
            // Still allow "Buchung 01.06.2021 … 12,00" style if amount present
            return $this->extractAmountFromLine($line) !== null;
        }

        return true;
    }

    /**
     * @param  array<int, string>  $block
     * @return array<string, mixed>|null
     */
    protected function parseBlock(array $block): ?array
    {
        $joined = implode("\n", $block);
        $dates = $this->extractDates($block[0]);
        if ($dates === []) {
            // Try any line in the block
            foreach ($block as $line) {
                $dates = $this->extractDates($line);
                if ($dates !== []) {
                    break;
                }
            }
        }
        if ($dates === []) {
            return null;
        }

        $amountData = null;
        $amountLineIndex = null;
        // Prefer last amount in block (amount column usually at end of booking)
        for ($i = count($block) - 1; $i >= 0; $i--) {
            $found = $this->extractAmountFromLine($block[$i]);
            if ($found !== null) {
                $amountData = $found;
                $amountLineIndex = $i;
                break;
            }
        }

        // Also try scanning the whole joined text for trailing amount
        if ($amountData === null) {
            $amountData = $this->extractAmountFromLine(preg_replace('/\s+/u', ' ', $joined) ?? $joined);
        }

        if ($amountData === null) {
            return null;
        }

        // Skip zero-amount Abschluss rows
        if (abs($amountData['amount']) < 0.01) {
            return null;
        }

        $bookingDate = $dates[0];
        $valueDate = $dates[1] ?? $dates[0];

        $purposeParts = [];
        $counterpart = null;
        $iban = null;

        foreach ($block as $i => $line) {
            if ($i === $amountLineIndex) {
                $line = $this->stripDatesAndAmount($line);
                if ($line === '') {
                    continue;
                }
            }

            if (preg_match(self::IBAN_PATTERN, $line, $ibanMatch)) {
                $iban = preg_replace('/\s+/', '', strtoupper($ibanMatch[0]));
                $line = trim(preg_replace(self::IBAN_PATTERN, '', $line) ?? $line);
            }

            // Value date in parentheses
            if (preg_match('/^\(\d{2}\.\d{2}\.(?:\d{4}|\d{2})\)$/', $line)) {
                $vd = $this->extractDates(trim($line, '()'));
                if ($vd !== []) {
                    $valueDate = $vd[0];
                }
                continue;
            }

            if (preg_match('/^(?:auftraggeber|empfänger|empfaenger|begünstigter|beguenstigter|name)\s*[:]\s*(.+)$/iu', $line, $m)) {
                $counterpart = trim($m[1]);
                continue;
            }

            $cleaned = $this->stripDatesAndAmount($line);
            if ($cleaned === '' || $this->isNoiseLine($cleaned)) {
                continue;
            }

            if ($counterpart === null && $this->looksLikeCounterpartName($cleaned) && $i > 0) {
                $counterpart = $cleaned;
                continue;
            }

            $purposeParts[] = $cleaned;
        }

        $purpose = trim(implode(' ', $purposeParts));

        return [
            'booking_date' => $bookingDate,
            'value_date' => $valueDate,
            'amount' => $amountData['amount'],
            'currency' => 'EUR',
            'purpose' => $purpose !== '' ? $purpose : null,
            'counterpart_name' => $counterpart,
            'counterpart_iban' => $iban,
        ];
    }

    /**
     * @return array<int, string> Y-m-d dates
     */
    protected function extractDates(string $line): array
    {
        if (!preg_match_all(self::DATE_PATTERN, $line, $matches)) {
            return [];
        }

        $dates = [];
        foreach ($matches['date'] as $raw) {
            $parsed = $this->parseDate($raw);
            if ($parsed !== null) {
                $dates[] = $parsed;
            }
        }

        return $dates;
    }

    /**
     * @return array{amount: float, raw: string}|null
     */
    protected function extractAmountFromLine(string $line): ?array
    {
        $line = str_replace(["\u{2212}", "\u{00AD}", "\x0c"], '-', $line);

        if (!preg_match(self::AMOUNT_PATTERN, $line, $m)) {
            return null;
        }

        // Avoid treating "00000000, DE11…" style as amount
        if (preg_match('/\bDE\d{2}\b/i', $line) && !preg_match('/\d,\d{2}/', $line)) {
            return null;
        }

        $sign = $m['sign'] ?? '';
        $suffix = $m['suffix'] ?? '';
        $amount = $this->parseAmount($m['amount'], $sign, $suffix);
        if ($amount === null) {
            return null;
        }

        if (abs($amount) < 0.01 || abs($amount) > 9_999_999.99) {
            return null;
        }

        return ['amount' => $amount, 'raw' => $m[0]];
    }

    protected function stripDatesAndAmount(string $line): string
    {
        $line = preg_replace(self::DATE_PATTERN, '', $line) ?? $line;
        $line = preg_replace(self::AMOUNT_PATTERN, '', $line) ?? $line;
        $line = preg_replace('/\b(?:EUR|€)\b/iu', '', $line) ?? $line;
        $line = preg_replace('/^\(\s*\)$/', '', trim($line)) ?? $line;

        return trim(preg_replace('/\s{2,}/', ' ', $line) ?? $line);
    }

    protected function looksLikeCounterpartName(string $line): bool
    {
        if (mb_strlen($line) < 3 || mb_strlen($line) > 80) {
            return false;
        }

        if (preg_match('/\d{2}\.\d{2}\./', $line)) {
            return false;
        }

        if (preg_match('/\d+,\d{2}/', $line)) {
            return false;
        }

        if (preg_match(self::IBAN_PATTERN, $line)) {
            return false;
        }

        if (!preg_match('/^[A-ZÄÖÜa-zäöüß][A-Za-zÄÖÜäöüß0-9\s\.\-&,\'\/]{2,}$/u', $line)) {
            return false;
        }

        return true;
    }

    protected function parseAmount(string $raw, string $sign = '', string $suffix = ''): ?float
    {
        $raw = trim($raw);
        $sign = trim($sign);
        $suffix = strtoupper(trim($suffix));

        $negative = in_array($sign, ['-', '−'], true)
            || in_array($suffix, ['-', '−', 'S'], true);

        $positiveForced = in_array($suffix, ['+', 'H'], true)
            || $sign === '+';

        $raw = str_replace(['€', 'EUR', ' ', "\xc2\xa0", '+', '-'], '', $raw);

        if (preg_match('/,\d{1,2}$/', $raw)) {
            $raw = str_replace('.', '', $raw);
            $raw = str_replace(',', '.', $raw);
        } else {
            $raw = str_replace(',', '', $raw);
        }

        if (!is_numeric($raw)) {
            return null;
        }

        $amount = (float) $raw;

        if ($positiveForced) {
            return abs($amount);
        }

        return $negative ? -abs($amount) : abs($amount);
    }

    protected function parseDate(string $raw): ?string
    {
        $raw = trim($raw);

        if (preg_match('/^(\d{2})\.(\d{2})\.(\d{4})$/', $raw, $m)) {
            try {
                $dt = Carbon::createFromDate((int) $m[3], (int) $m[2], (int) $m[1])->startOfDay();
                return $dt->format('Y-m-d');
            } catch (\Throwable $e) {
                return null;
            }
        }

        if (preg_match('/^(\d{2})\.(\d{2})\.(\d{2})$/', $raw, $m)) {
            $year = (int) $m[3];
            // Bank statements: 00–69 → 2000–2069, 70–99 → 1970–1999
            $year += $year <= 69 ? 2000 : 1900;
            try {
                $dt = Carbon::createFromDate($year, (int) $m[2], (int) $m[1])->startOfDay();
                return $dt->format('Y-m-d');
            } catch (\Throwable $e) {
                return null;
            }
        }

        return null;
    }
}
