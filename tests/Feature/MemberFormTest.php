<?php

namespace Tests\Feature;

use App\ContributionChange;
use App\Member;
use App\MemberType;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function admin(): User
    {
        return User::firstOrCreate(['email' => 'a@example.org'], ['name' => 'A', 'password' => bcrypt('x')]);
    }

    public function test_admin_creates_person_member(): void
    {
        $this->actingAs($this->admin())->post('/doCreateMember', [
            'mitgliedsstatus' => 'ORD', 'mitgliedsnummer' => 'M1',
            'bank' => 'B', 'iban' => 'DE02120300000000202051', 'bic' => 'BYLADEM1001', 'strasse' => 'Weg 1', 'plz' => '12345', 'ort' => 'Stadt',
            'mcanrede' => 'Frau', 'mcvorname' => 'Anna', 'mcnachname' => 'Beispiel',
            'mcgeburtsdatum' => '1990-05-04', 'mcemail' => 'anna@example.org',
        ])->assertRedirect('members')->assertSessionHasNoErrors();

        $m = Member::with('persons')->firstOrFail();
        $this->assertNull($m->firma);
        $this->assertSame('ORD', $m->mitgliedsstatus);
        $this->assertSame('d', $m->status);
        $this->assertTrue((bool) $m->approved);
        $this->assertSame('Anna Beispiel', $m->display_name);
        $p = $m->persons->first();
        $this->assertSame('e', $p->type);
        $this->assertSame('1990-05-04', $p->geburtsdatum->toDateString());
    }

    public function test_admin_creates_organization_with_billing_contact_and_conversion(): void
    {
        MemberType::create(['code' => 'SU', 'name' => 'Start-up', 'kind' => 'organization', 'annual_fee' => 110,
            'prorate_first_year' => false, 'converts_to_code' => 'FOE', 'converts_after_months' => 0, 'sort_order' => 90]);

        $this->actingAs($this->admin())->post('/doCreateMember', [
            'mitgliedsstatus' => 'SU', 'mitgliedsnummer' => 'M2', 'firma' => 'Muster GmbH', 'kurzname' => 'Muster',
            'bank' => 'B', 'iban' => 'DE02120300000000202051', 'bic' => 'BYLADEM1001', 'strasse' => 'Weg 1', 'plz' => '12345', 'ort' => 'Stadt', 'ustidnr' => 'DE1',
            'mcvorname' => 'Max', 'mcnachname' => 'Muster', 'mcemail' => 'max@example.org',
            'extraBillSet' => '1', 'bcvorname' => 'Bea', 'bcnachname' => 'Buch', 'bcemail' => 'bea@example.org',
            'mail1mail' => 'info@example.org', 'mail1vorname' => 'I', 'mail1nachname' => 'Info',
        ])->assertRedirect('members')->assertSessionHasNoErrors();

        $m = Member::with('persons')->firstOrFail();
        $this->assertSame('Muster GmbH', $m->display_name);
        $this->assertEqualsCanonicalizing(['f', 'b', 'a'], $m->persons->pluck('type')->all());
        $this->assertSame('bea@example.org', $m->billingContact()->email);
        $this->assertSame(1, ContributionChange::where('member_id', $m->id)->count());
    }

    public function test_validation_errors_and_unknown_type(): void
    {
        $this->actingAs($this->admin())->post('/doCreateMember', ['mitgliedsstatus' => 'ORD'])
            ->assertSessionHasErrors(['strasse', 'mcvorname', 'mcemail', 'mitgliedsnummer']);
        $this->actingAs($this->admin())->post('/doCreateMember', ['mitgliedsstatus' => 'XX'])
            ->assertSessionHasErrors('mitgliedsstatus');
        $this->assertSame(0, Member::count());
    }

    public function test_creation_form_renders_for_admin_and_public(): void
    {
        MemberType::where('code', 'FOE')->update(['public_signup' => false]);
        // Ohne Benutzer gilt die Instanz als nicht eingerichtet und leitet auf /setup-required um.
        $this->admin();

        $this->get('/createMember')->assertOk()->assertSee('Ordentliches Mitglied')->assertDontSee('Fördermitglied')->assertDontSee('value="KR"', false);
        $this->actingAs($this->admin())->get('/createMember/FOE')->assertOk()->assertSee('Fördermitglied')->assertSee('value="KR"', false)->assertSee('value="DB"', false);
    }

    public function test_edit_person_and_organization(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/doCreateMember', [
            'mitgliedsstatus' => 'ORD', 'mitgliedsnummer' => 'M1', 'bank' => 'B', 'iban' => 'DE02120300000000202051', 'bic' => 'BYLADEM1001', 'strasse' => 'Weg 1', 'plz' => '1', 'ort' => 'S',
            'mcvorname' => 'Anna', 'mcnachname' => 'Beispiel', 'mcemail' => 'anna@example.org',
        ]);
        $m = Member::firstOrFail();

        $this->get('/editMember/'.$m->id)->assertOk()->assertSee('Geburtsdatum')->assertSee('Ermäßigt');

        $this->post('/doEditMember/'.$m->id, [
            'user_id' => $m->id, 'mitgliedsstatus' => 'ERM', 'status' => 'd', 'strasse' => 'Neu 2', 'plz' => '2', 'ort' => 'X',
            'mitgliedsnummer' => 'M1', 'datepickerEintritt' => '2024-01-01',
            'anrede' => 'Frau', 'vorname' => 'Anna', 'nachname' => 'Neu', 'email' => 'anna@example.org', 'geburtsdatum' => '1991-01-02',
        ])->assertRedirect('members');

        $m = Member::with('persons')->find($m->id);
        $this->assertSame('ERM', $m->mitgliedsstatus);
        $this->assertSame('Anna Neu', $m->display_name);
        $this->assertSame('1991-01-02', $m->persons->first()->geburtsdatum->toDateString());

        $this->post('/doEditMember/'.$m->id, ['user_id' => $m->id, 'mitgliedsstatus' => 'NOPE', 'status' => 'd'])
            ->assertSessionHasErrors('mitgliedsstatus');
    }

    public function test_member_lists_endpoints(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/doCreateMember', [
            'mitgliedsstatus' => 'ORD', 'mitgliedsnummer' => 'M1', 'bank' => 'B', 'iban' => 'DE02120300000000202051', 'bic' => 'BYLADEM1001', 'strasse' => 'Weg 1', 'plz' => '1', 'ort' => 'S',
            'mcvorname' => 'Anna', 'mcnachname' => 'Beispiel', 'mcemail' => 'anna@example.org',
        ]);
        $this->get('/members')->assertOk()->assertSee('Ordentliches Mitglied');
        $this->getJson('/mem-normal?draw=1&start=0&length=10&order[0][column]=0&order[0][dir]=asc&columns[0][data]=id&search[value]=', ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertJsonPath('data.0.firmaRender', 'Anna Beispiel')->assertJsonPath('data.0.mitgliedsstatus', 'ORD');
        $this->get('/debkreds')->assertOk();
    }
}
