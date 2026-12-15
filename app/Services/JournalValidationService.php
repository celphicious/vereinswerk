<?php

namespace App\Services;

use App\Account;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class JournalValidationService
{
    private const UNUSUAL_AMOUNT_THRESHOLD = 100000;

    /** @var array<int, Account> */
    private array $accounts = [];

    /**
     * @return array{
     *     summary: array{
     *         total_bookings: int,
     *         total_amount: float,
     *         error_count: int,
     *         warning_count: int,
     *         status: string
     *     },
     *     errors: list<array{row: int, beleg_nr: ?string, field: string, message: string, bill_id: ?int, edit_url: ?string}>,
     *     warnings: list<array{row: int, beleg_nr: ?string, field: string, message: string, bill_id: ?int, edit_url: ?string}>
     * }
     */
    public function validate(Collection $bookings, Carbon $datefrom, Carbon $dateto): array
    {
        $this->accounts = Account::all()->keyBy('id')->all();

        $errors = [];
        $warnings = [];
        $totalAmount = 0.0;
        $row = 1;

        foreach ($bookings as $booking) {
            $belegNr = $booking->belegNr ?? null;
            $billId = isset($booking->bill_id) ? (int) $booking->bill_id : (isset($booking->id) ? (int) $booking->id : null);
            $isStorno = (bool) ($booking->is_storno ?? (($booking->rechnungstyp ?? null) === 's'));
            $amount = (float) ($booking->betrag ?? 0);
            $totalAmount += $amount;

            if ($this->isBlank($booking->belegdatum)) {
                $errors[] = $this->issue($row, $belegNr, 'belegdatum', 'Belegdatum fehlt.', $billId);
            } else {
                try {
                    $belegDate = Carbon::parse($booking->belegdatum);
                    if ($belegDate->lt($datefrom) || $belegDate->gt($dateto)) {
                        $errors[] = $this->issue(
                            $row,
                            $belegNr,
                            'belegdatum',
                            'Belegdatum liegt außerhalb des gewählten Zeitraums ('.$datefrom->format('d.m.Y').' – '.$dateto->format('d.m.Y').').',
                            $billId
                        );
                    }
                } catch (\Throwable) {
                    $errors[] = $this->issue($row, $belegNr, 'belegdatum', 'Belegdatum ist ungültig.', $billId);
                }
            }

            if ($booking->betrag === null || $booking->betrag === '') {
                $errors[] = $this->issue($row, $belegNr, 'betrag', 'Betrag fehlt.', $billId);
            } elseif ($isStorno) {
                if ($amount > 0) {
                    // Sollte durch Journal-Projektion bereits negiert sein; falls nicht: Fehler
                    $errors[] = $this->issue(
                        $row,
                        $belegNr,
                        'betrag',
                        'Stornorechnung hat positiven Betrag – bitte prüfen (erwartet negativ oder 0).',
                        $billId
                    );
                } elseif ($amount == 0.0) {
                    $warnings[] = $this->issue(
                        $row,
                        $belegNr,
                        'betrag',
                        'Stornorechnung mit 0,00 € (Original war vermutlich ebenfalls ohne Betrag).',
                        $billId
                    );
                } elseif (abs($amount) > self::UNUSUAL_AMOUNT_THRESHOLD) {
                    $warnings[] = $this->issue(
                        $row,
                        $belegNr,
                        'betrag',
                        'Ungewöhnlich hoher Stornobetrag: '.number_format($amount, 2, ',', '.').' €.',
                        $billId
                    );
                }
            } elseif ($amount < 0) {
                $errors[] = $this->issue(
                    $row,
                    $belegNr,
                    'betrag',
                    'Negativer Betrag nur bei Stornorechnungen erwartet.',
                    $billId
                );
            } elseif ($amount == 0.0) {
                $warnings[] = $this->issue(
                    $row,
                    $belegNr,
                    'betrag',
                    'Nullbetragsrechnung (0,00 €) – für manche Exporte ggf. weglassen.',
                    $billId
                );
            } elseif ($amount > self::UNUSUAL_AMOUNT_THRESHOLD) {
                $warnings[] = $this->issue(
                    $row,
                    $belegNr,
                    'betrag',
                    'Ungewöhnlich hoher Betrag: '.number_format($amount, 2, ',', '.').' €.',
                    $billId
                );
            }

            if ($this->isBlank($booking->buchungstext)) {
                $errors[] = $this->issue($row, $belegNr, 'buchungstext', 'Buchungstext fehlt.', $billId);
            }

            $this->validateAccount($row, $belegNr, 'sollkonto', $booking->sollkonto, $errors, $billId);
            $this->validateAccount($row, $belegNr, 'habenkonto', $booking->habenkonto, $errors, $billId);

            if (! $this->isEmptyAccount($booking->sollkonto) && ! $this->isEmptyAccount($booking->habenkonto)
                && (string) $booking->sollkonto === (string) $booking->habenkonto) {
                $errors[] = $this->issue($row, $belegNr, 'konten', 'Sollkonto und Habenkonto dürfen nicht identisch sein.', $billId);
            }

            if ($this->isBlank($booking->belegNr)) {
                $warnings[] = $this->issue($row, $belegNr, 'belegNr', 'Belegnummer fehlt.', $billId);
            }

            $row++;
        }

        $errorCount = count($errors);
        $warningCount = count($warnings);

        return [
            'summary' => [
                'total_bookings' => $bookings->count(),
                'total_amount' => round($totalAmount, 2),
                'error_count' => $errorCount,
                'warning_count' => $warningCount,
                'status' => $errorCount > 0 ? 'errors' : ($warningCount > 0 ? 'warnings' : 'ok'),
            ],
            'errors' => $errors,
            'warnings' => $warnings,
        ];
    }

    /**
     * @param list<array{row: int, beleg_nr: ?string, field: string, message: string, bill_id: ?int, edit_url: ?string}> $issues
     */
    private function validateAccount(int $row, ?string $belegNr, string $field, mixed $accountId, array &$issues, ?int $billId): void
    {
        $label = $field === 'sollkonto' ? 'Sollkonto' : 'Habenkonto';

        if ($this->isEmptyAccount($accountId)) {
            $issues[] = $this->issue($row, $belegNr, $field, $label.' fehlt. Bitte in der Rechnung unter Buchungsdaten setzen.', $billId);

            return;
        }

        $account = $this->accounts[(int) $accountId] ?? null;

        if ($account === null) {
            $issues[] = $this->issue($row, $belegNr, $field, $label.' (ID '.$accountId.') wurde nicht gefunden.', $billId);

            return;
        }

        if ($this->isBlank($account->accountNumber)) {
            $issues[] = $this->issue($row, $belegNr, $field, 'Kontonummer für '.$label.' ist leer.', $billId);
        }
    }

    private function isBlank(mixed $value): bool
    {
        return $value === null || $value === '';
    }

    private function isEmptyAccount(mixed $value): bool
    {
        return $value === null || $value === '' || $value === 0 || $value === '0';
    }

    /**
     * @return array{row: int, beleg_nr: ?string, field: string, message: string, bill_id: ?int, edit_url: ?string}
     */
    private function issue(int $row, ?string $belegNr, string $field, string $message, ?int $billId = null): array
    {
        return [
            'row' => $row,
            'beleg_nr' => $belegNr,
            'field' => $field,
            'message' => $message,
            'bill_id' => $billId,
            'edit_url' => $billId ? url('editBill/'.$billId) : null,
        ];
    }
}
