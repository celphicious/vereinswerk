<?php

namespace App\Support;

use App\Member;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class MemberRecipientQuery
{
    /**
     * Mitglieder für den Mailversand anhand Auswahl + Filter.
     *
     * @return Collection<int, Member>
     */
    public static function resolveMembers(Request $request): Collection
    {
        if ($request->input('selOrAll') === 'sel') {
            $ids = array_filter((array) $request->input('singlebill', []));
            $members = Member::query()->whereIn('id', $ids)->get();
        } else {
            $withBills = $request->has('withBills');
            $quitFrom = $withBills
                ? Carbon::createFromDate((int) $request->input('billperiod', now()->year), 1, 1)
                : Carbon::now();

            $allQuits = Member::query()->whereDate('kuendigung', '>=', $quitFrom)->get();
            $allActive = Member::query()->where('status', 'd')->get();
            $members = $allQuits->merge($allActive)->unique('id')->values();
        }

        return self::applyFilters($members, $request);
    }

    /**
     * @param  Collection<int, Member>  $members
     * @return Collection<int, Member>
     */
    public static function applyFilters(Collection $members, Request $request): Collection
    {
        $statuses = array_values(array_filter((array) $request->input('filter_status', [])));
        $types = array_values(array_filter((array) $request->input('filter_mitgliedsstatus', [])));
        $withoutIban = $request->boolean('filter_without_iban');
        $approvedOnly = $request->boolean('filter_approved_only', true);
        $excludeOptOut = $request->boolean('filter_exclude_newsletter_opt_out');
        $withBills = $request->has('withBills');

        // Bei Rechnungsversand Opt-out nie anwenden (Beitragsmail ist nicht abwählbar).
        if ($withBills) {
            $excludeOptOut = false;
        }

        $billableCodes = $withBills ? \App\MemberType::billable()->pluck('code')->all() : [];

        return $members->filter(function (Member $member) use ($billableCodes, $statuses, $types, $withoutIban, $approvedOnly, $excludeOptOut, $withBills) {
            // Rechnungsversand: keine nicht beitragspflichtigen Mitglieder (z. B. Ehren-/Kooperationsmitglieder: kein Beitrag, keine PDF).
            if ($withBills && !in_array($member->mitgliedsstatus, $billableCodes, true)) {
                return false;
            }
            if ($approvedOnly && !(bool) $member->approved) {
                return false;
            }
            if ($statuses !== [] && !in_array($member->status, $statuses, true)) {
                return false;
            }
            if ($types !== [] && !in_array($member->mitgliedsstatus, $types, true)) {
                return false;
            }
            if ($withoutIban) {
                $iban = trim((string) $member->iban);
                if ($iban !== '') {
                    return false;
                }
            }
            if ($excludeOptOut && (bool) $member->newsletter_opt_out) {
                return false;
            }

            return true;
        })->values();
    }
}
