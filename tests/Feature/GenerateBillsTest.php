<?php

namespace Tests\Feature;

use App\Bill;
use App\ContributionChange;
use App\Jobs\generateBills;
use App\Member;
use App\MemberType;
use App\Person;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Rechnungslauf: gleiche Ergebnisse wie die frühere hart kodierte Logik (je Mitgliedsart).
 */
class GenerateBillsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['filesystems.disks.invoices.root' => storage_path('framework/testing/invoices')]);
        foreach (['mwstsatz' => '0', 'club_name' => 'Musterverein e.V.', 'club_phone' => '1', 'club_fax' => '2', 'club_email' => 'k@example.org',
                  'club_address' => 'Musterstraße 1', 'club_code' => '12345 Musterstadt', 'club_website' => 'https://example.org',
                  'club_vorstand1' => 'A', 'club_vorstand2' => 'B', 'club_vorstand3' => 'C', 'club_vorstand4' => 'D', 'club_vorstand5' => '',
                  'club_gericht' => 'AG', 'club_steuernr' => '1', 'club_ustid' => 'DE1', 'club_bank' => 'Bank',
                  'club_iban' => 'DE02120300000000202051', 'club_bic' => 'BYLADEM1001', 'bill_note' => 'Hinweis'] as $k => $v) {
            \App\Setting::forceCreate(['attribut' => $k, 'wert' => $v]);
        }
        MemberType::create(['code' => 'SU', 'name' => 'Start-up', 'kind' => 'organization', 'annual_fee' => 110,
            'prorate_first_year' => false, 'converts_to_code' => 'FOE', 'converts_after_months' => 0, 'sort_order' => 90]);
    }

    protected function tearDown(): void
    {
        \Illuminate\Support\Facades\File::deleteDirectory(storage_path('framework/testing/invoices'));
        parent::tearDown();
    }

    private function person(string $code, ?string $eintritt, string $name = 'Anna', ?string $kuendigung = null): Member
    {
        $m = Member::forceCreate(['mitgliedsstatus' => $code, 'kurzname' => $code.'_'.$name, 'firma' => null, 'strasse' => 'Weg 1', 'plz' => '12345', 'ort' => 'Stadt',
            'status' => 'd', 'approved' => true, 'eintritt' => $eintritt, 'kuendigung' => $kuendigung]);
        Person::forceCreate(['type' => 'e', 'memberID' => $m->id, 'anrede' => 'Frau', 'vorname' => $name, 'nachname' => 'Test', 'email' => strtolower($name).'@example.org']);

        return $m;
    }

    private function org(string $code, ?string $eintritt, string $firma = 'Muster GmbH'): Member
    {
        $m = Member::forceCreate(['mitgliedsstatus' => $code, 'kurzname' => $firma, 'firma' => $firma, 'strasse' => 'Weg 1', 'plz' => '12345', 'ort' => 'Stadt',
            'status' => 'd', 'approved' => true, 'eintritt' => $eintritt]);
        Person::forceCreate(['type' => 'f', 'memberID' => $m->id, 'anrede' => 'Herr', 'vorname' => 'Max', 'nachname' => 'Muster', 'email' => 'max@example.org']);

        return $m;
    }

    private function run_job(int $year, array $ids): void
    {
        $user = User::firstOrCreate(['email' => 'admin@example.org'], ['name' => 'Admin', 'password' => bcrypt('x')]);
        (new generateBills($year, $ids, $user))->handle();
    }

    public function test_regular_member_gets_full_year_bill(): void
    {
        $m = $this->person('ORD', '2020-01-01');
        $this->run_job(2026, [$m->id]);

        $bill = Bill::where('memberID', $m->id)->firstOrFail();
        $this->assertEquals(60.0, (float) $bill->betrag);
        $this->assertSame('a', $bill->rechnungstyp);
        $this->assertSame('MB_2026_ORD_Anna_1.pdf', $bill->filePath);
    }

    public function test_member_joining_in_year_is_prorated(): void
    {
        $m = $this->person('ORD', '2026-03-10');
        $this->run_job(2026, [$m->id]);

        $this->assertSame('b', Bill::where('memberID', $m->id)->firstOrFail()->rechnungstyp);
    }

    public function test_free_type_gets_no_bill(): void
    {
        $m = $this->person('EHR', '2020-01-01');
        $this->run_job(2026, [$m->id]);

        $this->assertSame(0, Bill::count());
    }

    public function test_system_types_and_unknown_codes_get_no_bill(): void
    {
        $d = $this->org(MemberType::DEBITOR, '2020-01-01', 'Debitor GmbH');
        $x = $this->org('GIBTSNICHT', '2020-01-01', 'Unbekannt GmbH');
        $this->run_job(2026, [$d->id, $x->id]);

        $this->assertSame(0, Bill::count());
    }

    public function test_non_prorated_type_pays_full_year_when_joining(): void
    {
        $m = $this->org('SU', '2026-09-20');
        $this->run_job(2026, [$m->id]);

        $bill = Bill::where('memberID', $m->id)->firstOrFail();
        $this->assertEquals(110.0, (float) $bill->betrag);
        $this->assertSame('a', $bill->rechnungstyp);
    }

    public function test_automatic_conversion_changes_fee_in_following_year(): void
    {
        $m = $this->org('SU', '2025-05-10');
        app(\App\Services\ContributionChangeService::class)->ensureConversion($m);

        $this->run_job(2025, [$m->id]);
        $this->run_job(2026, [$m->id]);

        $this->assertEquals(110.0, (float) Bill::where('memberID', $m->id)->where('beitragsjahr', 2025)->value('betrag'));
        $this->assertEquals(240.0, (float) Bill::where('memberID', $m->id)->where('beitragsjahr', 2026)->value('betrag'), 'ab 2026 Fördermitglied (FOE)');
    }

    public function test_special_fee_from_contribution_change_wins(): void
    {
        $m = $this->person('ORD', '2020-01-01');
        ContributionChange::create(['member_id' => $m->id, 'effective_on' => '2026-01-01', 'from_mitgliedsstatus' => 'ORD',
            'to_mitgliedsstatus' => 'ERM', 'custom_beitrag' => 12.5, 'status' => ContributionChange::STATUS_SCHEDULED]);
        $this->run_job(2026, [$m->id]);

        $this->assertEquals(12.5, (float) Bill::where('memberID', $m->id)->value('betrag'));
    }
}
