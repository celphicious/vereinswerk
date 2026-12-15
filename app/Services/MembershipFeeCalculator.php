<?php

namespace App\Services;

use App\Member;
use App\MemberType;
use Carbon\Carbon;

/**
 * Berechnet Leistungszeitraum und Beitrag einer Mitgliedsrechnung für ein Beitragsjahr.
 *
 * Regeln (unverändert gegenüber der früheren hart kodierten Logik):
 *  - Standard: ganzes Jahr (1.1.–31.12.), Beitrag = Jahresbeitrag.
 *  - Eintritt im Beitragsjahr: bei Typen mit prorate_first_year ab dem Monat nach Eintritt (anteilig, 1/12 je Monat);
 *    bei Typen ohne prorate_first_year (z. B. Start-up) immer volles Jahr 1.1.–31.12.
 *  - Kündigung im Beitragsjahr: Leistungszeitraum endet mit dem Quartal der Kündigung.
 *  - Rechnungstyp 'a' = ganzjährig, 'b' = Teilzeitraum.
 */
class MembershipFeeCalculator
{
    /**
     * @return array{
     *     from_quarter: int, to_quarter: int, pay_date: Carbon, start_date: Carbon, end_date: Carbon,
     *     months: int|null, total: float, prorated: bool, rechnungstyp: string
     * }
     */
    public function calculate(Member $member, MemberType $type, float $annualFee, int $billperiod): array
    {
        $fromQuarter = 1;
        $toQuarter = 4;

        $kuendigung = !empty($member->kuendigung) ? Carbon::parse($member->kuendigung) : null;
        $eintritt = !empty($member->eintritt) ? Carbon::parse($member->eintritt) : null;

        if ($kuendigung && $billperiod == $kuendigung->year) {
            $toQuarter = $kuendigung->quarter;
        }

        $payDate = Carbon::createFromDate($billperiod, 1, 1);
        $fullYearInFirstYear = false;
        if ($eintritt && $billperiod == $eintritt->year) {
            if (!$type->prorate_first_year) {
                $fullYearInFirstYear = true;
            } else {
                $nextMonth = $eintritt->copy()->addMonth()->startOfMonth();
                $fromQuarter = $nextMonth->quarter;
                $payDate = $nextMonth;
            }
        }

        $startDate = $payDate->copy();
        $endDate = Carbon::createFromDate($billperiod, 12, 31);
        if ($kuendigung && $billperiod == $kuendigung->year) {
            $endDate = Carbon::create($billperiod, ($toQuarter - 1) * 3 + 1, 1)->lastOfQuarter();
        }

        if ($fullYearInFirstYear) {
            // Im Eintrittsjahr immer volles Jahr, unabhängig vom Eintrittsmonat
            $total = $annualFee;
            $startDate = Carbon::createFromDate($billperiod, 1, 1);
            $endDate = Carbon::createFromDate($billperiod, 12, 31);
            $months = null;
        } else {
            // ganze Monate inkl. Startmonat (Carbon 3 liefert Bruchteile, daher abschneiden)
            $months = (int) $startDate->diffInMonths($endDate) + 1;
            $total = ($annualFee / 12) * $months;
        }

        return [
            'from_quarter' => $fromQuarter,
            'to_quarter' => $toQuarter,
            'pay_date' => $payDate,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'months' => $months,
            'total' => (float) $total,
            'prorated' => !$fullYearInFirstYear && ($toQuarter != 4 || $fromQuarter != 1),
            'rechnungstyp' => ($toQuarter != 4 || $fromQuarter != 1) ? 'b' : 'a',
        ];
    }

    /** Bezeichnung der Position auf der Rechnung. */
    public function membershipLabel(MemberType $type): string
    {
        return 'Mitgliedschaft '.$type->name;
    }
}
