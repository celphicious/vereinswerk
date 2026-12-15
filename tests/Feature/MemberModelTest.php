<?php

namespace Tests\Feature;

use App\Member;
use App\MemberType;
use App\Person;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberModelTest extends TestCase
{
    use RefreshDatabase;

    private function member(string $code, ?string $firma, string $kurz = 'k'): Member
    {
        return Member::forceCreate([
            'mitgliedsstatus' => $code, 'kurzname' => $kurz, 'firma' => $firma,
            'strasse' => 's', 'plz' => '1', 'ort' => 'o', 'status' => 'd', 'approved' => true,
        ]);
    }

    public function test_person_member_uses_main_person_as_display_name(): void
    {
        $m = $this->member('ORD', null, 'ORD_a_b');
        Person::forceCreate(['type' => 'e', 'memberID' => $m->id, 'anrede' => 'Frau', 'titel' => 'Dr.', 'vorname' => 'Anna', 'nachname' => 'Beispiel', 'email' => 'a@example.org']);

        $m = Member::with('persons')->find($m->id);
        $this->assertTrue($m->isPerson());
        $this->assertSame('Dr. Anna Beispiel', $m->display_name);
        $this->assertSame('a@example.org', $m->billingContact()->email);
        $this->assertSame('Dr. Anna Beispiel', $m->toArray()['display_name']);
    }

    public function test_organization_member_uses_firma(): void
    {
        $m = $this->member('FOE', 'Muster GmbH');
        Person::forceCreate(['type' => 'f', 'memberID' => $m->id, 'anrede' => 'Herr', 'vorname' => 'Max', 'nachname' => 'Muster', 'email' => 'm@example.org']);
        Person::forceCreate(['type' => 'b', 'memberID' => $m->id, 'anrede' => 'Herr', 'vorname' => 'Bert', 'nachname' => 'Buch', 'email' => 'b@example.org']);

        $m = Member::with('persons')->find($m->id);
        $this->assertFalse($m->isPerson());
        $this->assertSame('Muster GmbH', $m->display_name);
        $this->assertSame('b@example.org', $m->billingContact()->email, 'Rechnungskontakt hat Vorrang');
        $this->assertSame('m@example.org', $m->mainPerson()->email);
    }

    public function test_legacy_person_placeholders_count_as_person(): void
    {
        $m = $this->member('FOE', '__pKred', 'KRP_1_Name');
        Person::forceCreate(['type' => 'e', 'memberID' => $m->id, 'anrede' => 'Herr', 'vorname' => 'Karl', 'nachname' => 'Kredit', 'email' => '']);

        $this->assertTrue(Member::find($m->id)->isPerson());
        $this->assertSame('Karl Kredit', Member::find($m->id)->display_name);
    }

    public function test_type_flags_billable_and_scopes(): void
    {
        $this->assertTrue($this->member('ORD', null)->isBillable());
        $this->assertFalse($this->member('EHR', null)->isBillable());
        $this->assertFalse($this->member(MemberType::DEBITOR, 'D GmbH', 'd')->isBillable());
        $this->assertSame(['ORD', 'ERM', 'FOE'], MemberType::billable()->ordered()->pluck('code')->all());
        $this->assertSame('Ehrenmitglied', $this->member('EHR', null, 'e')->type_name);
        $this->assertTrue($this->member(MemberType::KREDITOR, 'K GmbH', 'kr')->isKreditor());
    }

    public function test_type_cache_is_flushed_on_change(): void
    {
        $this->assertTrue(MemberType::codeIsBillable('ORD'));
        MemberType::where('code', 'ORD')->first()->update(['billable' => false]);
        $this->assertFalse(MemberType::codeIsBillable('ORD'));
    }
}
