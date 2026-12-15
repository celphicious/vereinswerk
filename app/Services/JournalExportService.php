<?php

namespace App\Services;

use App\Account;
use Carbon\Carbon;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Response as ResponseFacade;

class JournalExportService
{
    private const FORMATS = ['txt', 'datev_csv', 'lexware_csv', 'csv_generic'];

    /** @var array<int, Account> */
    private array $accounts = [];

    public function export(Collection $bookings, string $format, ?string $datefrom = null, ?string $dateto = null): Response
    {
        if (! in_array($format, self::FORMATS, true)) {
            abort(400, 'Unbekanntes Exportformat: '.$format);
        }

        $this->loadAccounts();

        $content = match ($format) {
            'txt' => $this->buildTxt($bookings),
            'datev_csv' => $this->buildDatevCsv($bookings),
            'lexware_csv' => $this->buildLexwareCsv($bookings),
            'csv_generic' => $this->buildGenericCsv($bookings),
        };

        $extension = match ($format) {
            'txt' => 'txt',
            'datev_csv', 'lexware_csv', 'csv_generic' => 'csv',
        };

        $label = ($datefrom && $dateto) ? $datefrom.'-'.$dateto : date('Y-m-d');
        $fileName = 'journal_'.$label.'.'.$extension;

        $mime = $format === 'txt' ? 'text/plain' : 'text/csv';

        return ResponseFacade::make($content, 200, [
            'Content-type' => $mime.'; charset=UTF-8',
            'Content-Disposition' => sprintf('attachment; filename="%s"', $fileName),
            'Content-Length' => strlen($content),
        ]);
    }

    private function loadAccounts(): void
    {
        $this->accounts = Account::all()->keyBy('id')->all();
    }

    private function accountNumber(mixed $accountId): string
    {
        if ($accountId === null || $accountId === '') {
            return '';
        }

        $account = $this->accounts[(int) $accountId] ?? null;

        return $account ? (string) $account->accountNumber : (string) $accountId;
    }

    private function formatDate(mixed $date): string
    {
        if ($date === null || $date === '') {
            return '';
        }

        return Carbon::parse($date)->format('d.m.Y');
    }

    private function formatAmount(mixed $amount, bool $germanDecimal = false): string
    {
        $value = (float) $amount;

        return $germanDecimal
            ? number_format($value, 2, ',', '')
            : number_format($value, 2, '.', '');
    }

    private function escapeCsvField(string $value): string
    {
        if (str_contains($value, ';') || str_contains($value, '"') || str_contains($value, "\n")) {
            return '"'.str_replace('"', '""', $value).'"';
        }

        return $value;
    }

    private function csvLine(array $fields): string
    {
        return implode(';', array_map(fn ($f) => $this->escapeCsvField((string) $f), $fields))."\n";
    }

    private function buildTxt(Collection $bookings): string
    {
        $content = "Nr.\tBeleg\tKSt.\tBelegdat.\tPeriode\tBelegnr.\tBuchungstext\tBetrag\tWhrg\tSollkto\tHabenkto\n";
        $counter = 1;

        foreach ($bookings as $booking) {
            $content .= $counter."\t[X]\t"
                .$booking->kostenstelle."\t"
                .$booking->belegdatum."\t"
                .$booking->periode."\t"
                .($booking->belegNr ?? '')."\t"
                .($booking->buchungstext ?? '')."\t"
                .$booking->betrag."\t"
                .($booking->waehrung ?? '')."\t"
                .$booking->sollkonto."\t"
                .$booking->habenkonto."\n";
            $counter++;
        }

        return $content;
    }

    private function buildDatevCsv(Collection $bookings): string
    {
        $content = $this->csvLine([
            'Belegdatum', 'Buchungstext', 'Betrag', 'Sollkonto', 'Habenkonto',
            'Belegfeld1', 'Belegfeld2', 'Kostenstelle', 'Währung',
        ]);

        foreach ($bookings as $booking) {
            $content .= $this->csvLine([
                $this->formatDate($booking->belegdatum),
                $booking->buchungstext ?? '',
                $this->formatAmount($booking->betrag, true),
                $this->accountNumber($booking->sollkonto),
                $this->accountNumber($booking->habenkonto),
                $booking->belegNr ?? '',
                '',
                $this->accountNumber($booking->kostenstelle),
                $booking->waehrung ?? 'EUR',
            ]);
        }

        return $content;
    }

    private function buildLexwareCsv(Collection $bookings): string
    {
        $content = $this->csvLine([
            'Datum', 'Belegnr', 'Buchungstext', 'Betrag', 'Soll', 'Haben',
            'Kostenstelle', 'Währung', 'Periode',
        ]);

        foreach ($bookings as $booking) {
            $content .= $this->csvLine([
                $this->formatDate($booking->belegdatum),
                $booking->belegNr ?? '',
                $booking->buchungstext ?? '',
                $this->formatAmount($booking->betrag, true),
                $this->accountNumber($booking->sollkonto),
                $this->accountNumber($booking->habenkonto),
                $this->accountNumber($booking->kostenstelle),
                $booking->waehrung ?? 'EUR',
                $booking->periode ?? '',
            ]);
        }

        return $content;
    }

    private function buildGenericCsv(Collection $bookings): string
    {
        $content = "\xEF\xBB\xBF";
        $content .= $this->csvLine([
            'Nr', 'Belegdatum', 'Periode', 'Belegnr', 'Buchungstext', 'Betrag',
            'Währung', 'Sollkonto', 'Habenkonto', 'Kostenstelle',
        ]);

        $counter = 1;
        foreach ($bookings as $booking) {
            $content .= $this->csvLine([
                $counter,
                $this->formatDate($booking->belegdatum),
                $booking->periode ?? '',
                $booking->belegNr ?? '',
                $booking->buchungstext ?? '',
                $this->formatAmount($booking->betrag, true),
                $booking->waehrung ?? 'EUR',
                $this->accountNumber($booking->sollkonto),
                $this->accountNumber($booking->habenkonto),
                $this->accountNumber($booking->kostenstelle),
            ]);
            $counter++;
        }

        return $content;
    }
}
