<?php

namespace Tests\Feature;

use App\Member;
use App\MemberType;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberTypeAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->actingAs(User::forceCreate(['name' => 'A', 'email' => 'a@example.org', 'password' => bcrypt('x')]));
    }

    private function payload(array $over = []): array
    {
        return $over + ['name' => 'Jugend', 'code' => 'jug', 'kind' => 'person', 'annual_fee' => '30.50',
            'billable' => '1', 'prorate_first_year' => '1', 'public_signup' => '1', 'active' => '1', 'color' => '#112233'];
    }

    public function test_pages_render_and_old_route_redirects(): void
    {
        $this->get('/memberTypes')->assertOk()->assertSee('Ordentliches Mitglied')->assertSee('Debitor');
        $this->get('/memberTypes/create')->assertOk();
        $this->get('/memberTypes/'.MemberType::where('code', 'ORD')->value('id').'/edit')->assertOk();
        $this->get('/editFees')->assertRedirect(route('memberTypes'));
    }

    public function test_store_update_and_validation(): void
    {
        $this->post('/memberTypes', $this->payload())->assertRedirect(route('memberTypes'));
        $t = MemberType::where('code', 'JUG')->firstOrFail();
        $this->assertEquals(30.5, $t->annual_fee);
        $this->assertSame('#112233', $t->color);
        $this->assertFalse($t->is_system);

        $this->post('/memberTypes', $this->payload(['code' => 'DB']))->assertSessionHasErrors('code');
        $this->post('/memberTypes', $this->payload(['code' => 'JUG']))->assertSessionHasErrors('code');
        $this->post('/memberTypes', $this->payload(['code' => 'ZZ', 'converts_to_code' => 'ORD']))->assertSessionHasErrors('converts_after_months');
        $this->post('/memberTypes', $this->payload(['code' => 'ZZ', 'color' => 'red']))->assertSessionHasErrors('color');

        $this->post('/memberTypes/'.$t->id, $this->payload(['name' => 'Jugend neu', 'billable' => null, 'converts_to_code' => 'ORD', 'converts_after_months' => 96]))
            ->assertRedirect(route('memberTypes'));
        $t->refresh();
        $this->assertSame('Jugend neu', $t->name);
        $this->assertFalse($t->billable);
        $this->assertSame('ORD', $t->converts_to_code);
        $this->assertSame('JUG', $t->code);
    }

    public function test_system_types_cannot_be_edited_or_deleted(): void
    {
        $id = MemberType::where('code', 'DB')->value('id');
        $this->get('/memberTypes/'.$id.'/edit')->assertNotFound();
        $this->post('/memberTypes/'.$id.'/delete')->assertNotFound();
        $this->post('/memberTypes/'.$id.'/toggle')->assertNotFound();
    }

    public function test_delete_refused_with_members_but_deactivate_works(): void
    {
        Member::forceCreate(['mitgliedsstatus' => 'ERM', 'kurzname' => 'x', 'strasse' => 's', 'plz' => '1', 'ort' => 'o', 'status' => 'd', 'approved' => true]);
        $erm = MemberType::where('code', 'ERM')->first();

        $this->post('/memberTypes/'.$erm->id.'/delete')->assertSessionHas('error');
        $this->assertTrue(MemberType::where('code', 'ERM')->exists());

        $this->post('/memberTypes/'.$erm->id.'/toggle');
        $this->assertFalse($erm->fresh()->active);
        $this->get('/createMember')->assertDontSee('value="ERM"', false)->assertSee('value="ORD"', false);

        $foe = MemberType::where('code', 'FOE')->first();
        $this->post('/memberTypes/'.$foe->id.'/delete')->assertSessionHas('success');
        $this->assertFalse(MemberType::where('code', 'FOE')->exists());
    }

    public function test_ordering_with_arrows_and_reorder(): void
    {
        $ids = MemberType::membership()->ordered()->pluck('id', 'code');
        $this->post('/memberTypes/'.$ids['ERM'].'/move', ['direction' => 'up']);
        $this->assertSame(['ERM', 'ORD', 'FOE', 'EHR'], MemberType::membership()->ordered()->pluck('code')->all());

        $this->postJson('/memberTypes/reorder', ['order' => [$ids['EHR'], $ids['FOE'], $ids['ORD'], $ids['ERM']]])->assertOk();
        $this->assertSame(['EHR', 'FOE', 'ORD', 'ERM'], MemberType::membership()->ordered()->pluck('code')->all());
    }

    public function test_apply_preset_from_ui(): void
    {
        $this->post('/memberTypes/preset', ['preset' => 'sportverein'])->assertSessionHas('success');
        $this->assertTrue(MemberType::where('code', 'ERW')->exists());
        $this->post('/memberTypes/preset', ['preset' => 'x'])->assertSessionHas('error');
    }
}
