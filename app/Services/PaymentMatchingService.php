<?php

namespace App\Services;

use App\BankTransaction;
use App\Bill;
use App\BillAuditLog;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class PaymentMatchingService
{
    public function __construct(
        protected PdfStatementParser $pdfParser
    ) {
    }

    /**
     * Parse CSV, CAMT.053 or PDF upload, store new transactions, run matching.
     *
     * @return array{imported:int,skipped:int,auto_matched:int,review:int,format:string}
     */
    public function importAndMatch(UploadedFile $file): array
    {
        $content = $file->get();
        $format = $this->detectFormat($file, $content);
        $rows = match ($format) {
            'camt' => $this->parseCamt053($content),
            'pdf' => $this->parsePdf($file),
            default => $this->parseCsv($content),
        };

        if ($format === 'pdf' && $rows === []) {
            throw new \InvalidArgumentException(
                'Aus dem PDF konnten keine Buchungen erkannt werden. Bitte CSV oder CAMT/XML verwenden, oder ein textbasiertes Kontoauszugs-PDF (kein Scan).'
            );
        }

        $imported = 0;
        $skipped = 0;
        $transactions = collect();

        foreach ($rows as $row) {
            $hash = $this->hashRow($row);
            if (BankTransaction::where('source_hash', $hash)->exists()) {
                $skipped++;
                continue;
            }

            $tx = BankTransaction::create([
                'booking_date' => $row['booking_date'] ?? null,
                'value_date' => $row['value_date'] ?? null,
                'amount' => $row['amount'],
                'currency' => $row['currency'] ?? 'EUR',
                'purpose' => $row['purpose'] ?? null,
                'counterpart_name' => $row['counterpart_name'] ?? null,
                'counterpart_iban' => $row['counterpart_iban'] ?? null,
                'source_format' => $format,
                'source_hash' => $hash,
                'status' => 'pending',
            ]);
            $transactions->push($tx);
            $imported++;
        }

        $result = $this->matchTransactions($transactions);

        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'auto_matched' => $result['auto_matched'],
            'review' => $result['review'],
            'format' => $format,
        ];
    }

    public function matchTransactions(Collection $transactions): array
    {
        $openBills = Bill::openItems()
            ->whereIn('rechnungstyp', ['a', 'b', 'c'])
            ->get();

        $auto = 0;
        $review = 0;

        foreach ($transactions as $tx) {
            if (!$tx->isIncoming()) {
                $tx->status = 'ignored';
                $tx->match_confidence = 'none';
                $tx->save();
                continue;
            }

            $exact = $this->findExactMatch($tx, $openBills);
            if ($exact) {
                $this->applyMatch($tx, $exact, 'exact', true);
                $openBills = $openBills->reject(fn ($b) => $b->id === $exact->id)->values();
                $auto++;
                continue;
            }

            $suggested = $this->findSuggestedMatch($tx, $openBills);
            if ($suggested) {
                $tx->bill_id = $suggested->id;
                $tx->match_confidence = 'suggested';
                $tx->status = 'pending';
                $tx->save();
                $review++;
                continue;
            }

            $tx->match_confidence = 'none';
            $tx->status = 'unmatched';
            $tx->save();
            $review++;
        }

        return ['auto_matched' => $auto, 'review' => $review];
    }

    public function confirmMatch(BankTransaction $tx, Bill $bill): void
    {
        $this->applyMatch($tx, $bill, 'exact', true);
    }

    public function ignoreTransaction(BankTransaction $tx): void
    {
        $tx->status = 'ignored';
        $tx->bill_id = null;
        $tx->match_confidence = 'none';
        $tx->matched_by = Auth::id();
        $tx->matched_at = now();
        $tx->save();
    }

    protected function applyMatch(BankTransaction $tx, Bill $bill, string $confidence, bool $markPaid): void
    {
        $tx->bill_id = $bill->id;
        $tx->match_confidence = $confidence;
        $tx->status = 'matched';
        $tx->matched_by = Auth::id();
        $tx->matched_at = now();
        $tx->save();

        if ($markPaid && !$bill->bezahlt) {
            $bill->bezahlt = true;
            $bill->bezahlt_am = ($tx->value_date ?? $tx->booking_date ?? now())->format('Y-m-d');
            $bill->save();

            BillAuditLog::record($bill->id, 'matched_paid', [
                'bank_transaction_id' => $tx->id,
                'amount' => (float) $tx->amount,
                'purpose' => $tx->purpose,
                'confidence' => $confidence,
                'source_format' => $tx->source_format,
            ]);
        }
    }

    protected function findExactMatch(BankTransaction $tx, Collection $bills): ?Bill
    {
        $purpose = $this->normalizePurpose($tx->purpose);
        $amount = round((float) $tx->amount, 2);

        foreach ($bills as $bill) {
            $brutto = round($bill->bruttoBetrag(), 2);
            if (abs($brutto - $amount) > 0.01) {
                continue;
            }
            if ($this->purposeContainsInvoiceRef($purpose, $bill->rechnungszeichen)) {
                return $bill;
            }
        }

        return null;
    }

    protected function findSuggestedMatch(BankTransaction $tx, Collection $bills): ?Bill
    {
        $purpose = $this->normalizePurpose($tx->purpose);
        $amount = round((float) $tx->amount, 2);
        $amountHits = [];

        foreach ($bills as $bill) {
            $brutto = round($bill->bruttoBetrag(), 2);
            if (abs($brutto - $amount) <= 0.01) {
                $amountHits[] = $bill;
            }
            if ($this->purposeContainsInvoiceRef($purpose, $bill->rechnungszeichen)) {
                return $bill;
            }
        }

        return count($amountHits) === 1 ? $amountHits[0] : null;
    }

    protected function purposeContainsInvoiceRef(string $purpose, ?string $zeichen): bool
    {
        if (empty($zeichen)) {
            return false;
        }

        $variants = [
            strtoupper($zeichen),
            strtoupper(str_replace('_', '', $zeichen)),
            strtoupper(str_replace('_', ' ', $zeichen)),
            strtoupper(str_replace('_', '-', $zeichen)),
        ];

        foreach ($variants as $variant) {
            if ($variant !== '' && str_contains($purpose, $variant)) {
                return true;
            }
        }

        return false;
    }

    protected function normalizePurpose(?string $purpose): string
    {
        $purpose = Str::upper((string) $purpose);
        $purpose = preg_replace('/\s+/', ' ', $purpose) ?? $purpose;
        return trim($purpose);
    }

    protected function detectFormat(UploadedFile $file, string $content): string
    {
        $name = strtolower($file->getClientOriginalName());
        if (str_ends_with($name, '.pdf')) {
            return 'pdf';
        }
        if (str_ends_with($name, '.xml') || str_contains($content, 'Document') && str_contains($content, 'BkToCstmrStmt')) {
            return 'camt';
        }
        if (str_starts_with(ltrim($content), '<?xml') || str_contains($content, 'urn:iso:std:iso:20022')) {
            return 'camt';
        }
        return 'csv';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function parsePdf(UploadedFile $file): array
    {
        $path = $file->getRealPath();
        if ($path === false) {
            return [];
        }

        return $this->pdfParser->parse($path);
    }

    protected function hashRow(array $row): string
    {
        return hash('sha256', implode('|', [
            $row['booking_date'] ?? '',
            $row['value_date'] ?? '',
            number_format((float) $row['amount'], 2, '.', ''),
            trim((string) ($row['purpose'] ?? '')),
            trim((string) ($row['counterpart_iban'] ?? '')),
            trim((string) ($row['counterpart_name'] ?? '')),
        ]));
    }

    /**
     * Bank-CSV (Semikolon) mit Header-Erkennung.
     */
    protected function parseCsv(string $content): array
    {
        $content = $this->stripBom($content);
        $lines = preg_split('/\r\n|\n|\r/', $content) ?: [];
        $lines = array_values(array_filter($lines, fn ($l) => trim($l) !== ''));
        if (count($lines) < 2) {
            return [];
        }

        $delimiter = substr_count($lines[0], ';') >= substr_count($lines[0], ',') ? ';' : ',';
        $header = str_getcsv(array_shift($lines), $delimiter);
        $header = array_map(fn ($h) => $this->normalizeHeader($h), $header);

        $map = $this->mapCsvColumns($header);
        $rows = [];

        foreach ($lines as $line) {
            $cols = str_getcsv($line, $delimiter);
            if (count($cols) < 2) {
                continue;
            }

            $amountRaw = $this->col($cols, $map['amount'] ?? null);
            $amount = $this->parseAmount($amountRaw);
            if ($amount === null) {
                continue;
            }

            $rows[] = [
                'booking_date' => $this->parseDate($this->col($cols, $map['booking_date'] ?? null)),
                'value_date' => $this->parseDate($this->col($cols, $map['value_date'] ?? null)),
                'amount' => $amount,
                'currency' => $this->col($cols, $map['currency'] ?? null) ?: 'EUR',
                'purpose' => $this->col($cols, $map['purpose'] ?? null),
                'counterpart_name' => $this->col($cols, $map['counterpart_name'] ?? null),
                'counterpart_iban' => $this->col($cols, $map['counterpart_iban'] ?? null),
            ];
        }

        return $rows;
    }

    protected function parseCamt053(string $content): array
    {
        $xml = @simplexml_load_string($content);
        if ($xml === false) {
            return [];
        }

        $xml->registerXPathNamespace('a', 'urn:iso:std:iso:20022:tech:xsd:camt.053.001.02');
        $xml->registerXPathNamespace('b', 'urn:iso:std:iso:20022:tech:xsd:camt.053.001.08');

        $entries = $xml->xpath('//*[local-name()="Ntry"]') ?: [];
        $rows = [];

        foreach ($entries as $entry) {
            $amtNode = $entry->xpath('.//*[local-name()="Amt"]')[0] ?? null;
            $cdtDbt = (string) ($entry->xpath('.//*[local-name()="CdtDbtInd"]')[0] ?? 'CRDT');
            $amount = $amtNode !== null ? (float) ((string) $amtNode) : 0.0;
            if (strtoupper($cdtDbt) === 'DBIT') {
                $amount = -abs($amount);
            } else {
                $amount = abs($amount);
            }

            $currency = 'EUR';
            if ($amtNode !== null) {
                foreach ($amtNode->attributes() as $attrName => $attrVal) {
                    if (strtolower((string) $attrName) === 'ccy') {
                        $currency = (string) $attrVal;
                    }
                }
            }

            $booking = (string) ($entry->xpath('.//*[local-name()="BookgDt"]/*[local-name()="Dt"]')[0] ?? '');
            $value = (string) ($entry->xpath('.//*[local-name()="ValDt"]/*[local-name()="Dt"]')[0] ?? '');
            $purposeParts = $entry->xpath('.//*[local-name()="Ustrd"]') ?: [];
            $purpose = trim(implode(' ', array_map(fn ($p) => (string) $p, $purposeParts)));
            $name = (string) ($entry->xpath('.//*[local-name()="RltdPties"]//*[local-name()="Nm"]')[0] ?? '');
            $iban = (string) ($entry->xpath('.//*[local-name()="RltdPties"]//*[local-name()="IBAN"]')[0] ?? '');

            $rows[] = [
                'booking_date' => $this->parseDate($booking),
                'value_date' => $this->parseDate($value),
                'amount' => $amount,
                'currency' => $currency ?: 'EUR',
                'purpose' => $purpose ?: null,
                'counterpart_name' => $name ?: null,
                'counterpart_iban' => $iban ?: null,
            ];
        }

        return $rows;
    }

    protected function mapCsvColumns(array $header): array
    {
        $map = [];
        foreach ($header as $i => $name) {
            if (preg_match('/buchungstag|booking|datum/', $name) && !isset($map['booking_date'])) {
                $map['booking_date'] = $i;
            } elseif (preg_match('/valuta|wertstellung|value/', $name)) {
                $map['value_date'] = $i;
            } elseif (preg_match('/verwendungszweck|purpose|buchungstext|zahlungspflichtiger/', $name) && !isset($map['purpose'])) {
                // Prefer dedicated Verwendungszweck over Buchungstext if both exist
                if (str_contains($name, 'verwendungszweck') || !isset($map['purpose'])) {
                    if (str_contains($name, 'verwendungszweck')) {
                        $map['purpose'] = $i;
                    } elseif (!isset($map['purpose'])) {
                        $map['purpose'] = $i;
                    }
                }
            } elseif (preg_match('/betrag|amount|umsatz/', $name)) {
                $map['amount'] = $i;
            } elseif (preg_match('/waehrung|currency|whg/', $name)) {
                $map['currency'] = $i;
            } elseif (preg_match('/auftraggeber|empfaenger|name|beguenstigter/', $name)) {
                $map['counterpart_name'] = $i;
            } elseif (preg_match('/iban/', $name)) {
                $map['counterpart_iban'] = $i;
            }
        }

        // Second pass: if "verwendungszweck" exists, prefer it
        foreach ($header as $i => $name) {
            if (str_contains($name, 'verwendungszweck')) {
                $map['purpose'] = $i;
            }
        }

        return $map;
    }

    protected function normalizeHeader(string $header): string
    {
        $header = $this->stripBom($header);
        $header = Str::lower(trim($header));
        $header = str_replace(['ä', 'ö', 'ü', 'ß'], ['ae', 'oe', 'ue', 'ss'], $header);
        return preg_replace('/[^a-z0-9]+/', '', $header) ?? $header;
    }

    protected function col(array $cols, ?int $index): ?string
    {
        if ($index === null || !array_key_exists($index, $cols)) {
            return null;
        }
        $val = trim((string) $cols[$index]);
        return $val === '' ? null : $val;
    }

    protected function parseAmount(?string $raw): ?float
    {
        if ($raw === null || $raw === '') {
            return null;
        }
        $raw = trim($raw);
        $negative = str_contains($raw, '-') || str_ends_with($raw, 'S') || str_ends_with(strtoupper($raw), ' DB');
        $raw = str_replace(['€', 'EUR', ' ', "\xc2\xa0"], '', $raw);
        $raw = str_replace(['S', 'H', 'DB', 'CR'], '', strtoupper($raw));
        // German: 1.234,56 vs English 1,234.56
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
        return $negative ? -abs($amount) : $amount;
    }

    protected function parseDate(?string $raw): ?string
    {
        if (empty($raw)) {
            return null;
        }
        $raw = trim($raw);
        foreach (['d.m.Y', 'Y-m-d', 'd/m/Y', 'Ymd'] as $format) {
            try {
                $dt = Carbon::createFromFormat($format, $raw);
                if ($dt !== false) {
                    return $dt->format('Y-m-d');
                }
            } catch (\Throwable $e) {
                // try next
            }
        }
        try {
            return Carbon::parse($raw)->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function stripBom(string $content): string
    {
        if (str_starts_with($content, "\xEF\xBB\xBF")) {
            return substr($content, 3);
        }
        return $content;
    }
}
