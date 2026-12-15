<?php

namespace Tests\Feature;

use App\ContributionChange;
use App\Member;
use App\MemberType;
use App\Services\ContributionChangeService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContributionChangeServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        MemberType::create([
            'code' => 'SU', 'name' => 'Start-up', 'kind' => 'organization', 'annual_fee' => 110,
            'billable' => true, 'prorate_first_year' => false,
            'converts_to_code' => 'ORD', 'converts_after_months' => 0, 'sort_order' => 100,
        ]);
    }

    private function member(string $code, string $eintritt): Member
    {
        return Member::forceCreate([
            'mitgliedsstatus' => $code, 'kurzname' => 'k'.$code, 'firma' => 'F '.$code,
            'strasse' => 's', 'plz' => '1', 'ort' => 'o', 'status' => 'd', 'approved' => true,
            'eintritt' => $eintritt,
        ]);
    }

    public function test_conversion_date_snaps_to_new_year(): void
    {
        $date = fn (string $eintritt, int $months) => ContributionChangeService::conversionDate(Carbon::parse($eintritt), $months)->toDateString();

        // 0 Monate: wie bisher Start-up -> OK zum 1.1. des Folgejahres
        $this->assertSame('2026-01-01', $date('2025-03-15', 0));
        $this->assertSame('2026-01-01', $date('2025-01-01', 0));
        $this->assertSame('2026-01-01', $date('2025-12-31', 0));
        // 24 Monate ab 15.03.2025 = 15.03.2027 -> 1.1.2028
        $this->assertSame('2028-01-01', $date('2025-03-15', 24));
        // genau ein Jahr ab 1.1.2025 -> 1.1.2026
        $this->assertSame('2026-01-01', $date('2025-01-01', 12));
    }

    public function test_ensure_conversion_schedules_change_and_apply_due_converts(): void
    {
        $member = $this->member('SU', '2025-03-15');
        $service = app(ContributionChangeService::class);

        $change = $service->ensureConversion($member);

        $this->assertNotNull($change);
        $this->assertSame('SU', $change->from_mitgliedsstatus);
        $this->assertSame('ORD', $change->to_mitgliedsstatus);
        $this->assertSame('2026-01-01', $change->effective_on->toDateString());
        $this->assertTrue($change->isAutoConversion());

        // idempotent
        $this->assertSame($change->id, $service->ensureConversion($member)->id);
        $this->assertSame(1, ContributionChange::count());

        $this->assertSame(0, $service->applyDue(Carbon::parse('2025-12-31')));
        $this->assertSame('SU', $member->fresh()->mitgliedsstatus);

        $this->assertSame(1, $service->applyDue(Carbon::parse('2026-01-02')));
        $this->assertSame('ORD', $member->fresh()->mitgliedsstatus);
        $this->assertSame(ContributionChange::STATUS_APPLIED, $change->fresh()->status);
    }

    public function test_effective_type_at_billing_date_follows_the_conversion(): void
    {
        $member = $this->member('SU', '2025-03-15');
        app(ContributionChangeService::class)->ensureConversion($member);

        $this->assertSame('SU', ContributionChange::resolveFor($member, '2025-01-01')['mitgliedsstatus']);
        $this->assertSame('ORD', ContributionChange::resolveFor($member, '2026-01-01')['mitgliedsstatus']);
    }

    public function test_no_conversion_for_types_without_rule_and_cancel_on_type_change(): void
    {
        $service = app(ContributionChangeService::class);
        $this->assertNull($service->ensureConversion($this->member('ORD', '2025-03-15')));

        $member = $this->member('SU', '2025-03-15');
        $service->ensureConversion($member);
        $member->mitgliedsstatus = 'ERM';
        $member->save();
        $this->assertSame(1, $service->cancelConversion($member));
        $this->assertNull($service->ensureConversion($member));
        $this->assertSame(ContributionChange::STATUS_CANCELLED, ContributionChange::first()->status);
    }

    public function test_ensure_all_conversions_picks_up_existing_members(): void
    {
        $this->member('SU', '2025-05-01');
        $this->member('ORD', '2025-05-01');

        $this->assertSame(1, app(ContributionChangeService::class)->ensureAllConversions());
        $this->assertSame(1, ContributionChange::count());
    }

    public function test_manual_scheduled_change_is_not_overridden(): void
    {
        $member = $this->member('SU', '2025-03-15');
        ContributionChange::create([
            'member_id' => $member->id, 'effective_on' => '2027-01-01', 'from_mitgliedsstatus' => 'SU',
            'to_mitgliedsstatus' => 'FOE', 'status' => ContributionChange::STATUS_SCHEDULED, 'note' => 'manuell',
        ]);

        $this->assertNull(app(ContributionChangeService::class)->ensureConversion($member));
        $this->assertSame(1, ContributionChange::count());
    }
}
