<?php

namespace Tests\Unit;

use App\Member;
use App\MemberType;
use App\Services\MembershipFeeCalculator;
use Carbon\Carbon;
use Tests\TestCase;

/**
 * Beitragsberechnung je Mitgliedsart (reine Rechenlogik, keine Datenbank).
 */
class MembershipFeeCalculatorTest extends TestCase
{
    private function type(array $attrs = []): MemberType
    {
        return new MemberType($attrs + [
            'code' => 'ORD', 'name' => 'Ordentlich', 'kind' => 'person',
            'annual_fee' => 120, 'billable' => true, 'prorate_first_year' => true,
        ]);
    }

    private function member(?string $eintritt, ?string $kuendigung = null): Member
    {
        $m = new Member();
        $m->eintritt = $eintritt ? Carbon::parse($eintritt) : null;
        $m->kuendigung = $kuendigung ? Carbon::parse($kuendigung) : null;

        return $m;
    }

    public function test_full_year_for_existing_member(): void
    {
        $r = (new MembershipFeeCalculator())->calculate($this->member('2020-03-15'), $this->type(), 120.0, 2026);

        $this->assertSame('2026-01-01', $r['start_date']->toDateString());
        $this->assertSame('2026-12-31', $r['end_date']->toDateString());
        $this->assertSame(12, $r['months']);
        $this->assertEqualsWithDelta(120.0, $r['total'], 0.001);
        $this->assertSame('a', $r['rechnungstyp']);
        $this->assertSame(1, $r['from_quarter']);
        $this->assertSame(4, $r['to_quarter']);
    }

    public function test_prorated_in_year_of_joining_starts_next_month(): void
    {
        $r = (new MembershipFeeCalculator())->calculate($this->member('2026-03-15'), $this->type(), 120.0, 2026);

        // Eintritt im März -> Beitrag ab April = 9 Monate
        $this->assertSame('2026-04-01', $r['start_date']->toDateString());
        $this->assertSame(9, $r['months']);
        $this->assertEqualsWithDelta(90.0, $r['total'], 0.001);
        $this->assertSame('b', $r['rechnungstyp']);
        $this->assertSame(2, $r['from_quarter']);
    }

    public function test_full_year_in_first_year_when_not_prorated(): void
    {
        $type = $this->type(['code' => 'SU', 'prorate_first_year' => false, 'annual_fee' => 110]);
        $r = (new MembershipFeeCalculator())->calculate($this->member('2026-09-20'), $type, 110.0, 2026);

        $this->assertSame('2026-01-01', $r['start_date']->toDateString());
        $this->assertSame('2026-12-31', $r['end_date']->toDateString());
        $this->assertEqualsWithDelta(110.0, $r['total'], 0.001);
        $this->assertSame('a', $r['rechnungstyp']);
    }

    public function test_not_prorated_type_pays_normally_in_following_years(): void
    {
        $type = $this->type(['prorate_first_year' => false]);
        $r = (new MembershipFeeCalculator())->calculate($this->member('2025-09-20'), $type, 120.0, 2026);

        $this->assertEqualsWithDelta(120.0, $r['total'], 0.001);
        $this->assertSame(12, $r['months']);
    }

    public function test_cancellation_ends_with_quarter_of_cancellation(): void
    {
        $r = (new MembershipFeeCalculator())->calculate($this->member('2020-01-01', '2026-06-30'), $this->type(), 120.0, 2026);

        $this->assertSame('2026-06-30', $r['end_date']->toDateString());
        $this->assertSame(2, $r['to_quarter']);
        $this->assertSame(6, $r['months']);
        $this->assertEqualsWithDelta(60.0, $r['total'], 0.001);
        $this->assertSame('b', $r['rechnungstyp']);
    }

    public function test_joining_and_cancelling_in_same_year(): void
    {
        $r = (new MembershipFeeCalculator())->calculate($this->member('2026-01-10', '2026-09-30'), $this->type(), 120.0, 2026);

        // ab Februar bis Ende Q3 = 8 Monate
        $this->assertSame('2026-02-01', $r['start_date']->toDateString());
        $this->assertSame('2026-09-30', $r['end_date']->toDateString());
        $this->assertSame(8, $r['months']);
        $this->assertEqualsWithDelta(80.0, $r['total'], 0.001);
    }

    public function test_membership_label_uses_type_name(): void
    {
        $this->assertSame('Mitgliedschaft Ordentlich', (new MembershipFeeCalculator())->membershipLabel($this->type()));
    }
}
