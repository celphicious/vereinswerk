<?php

namespace Tests\Feature;

use App\Member;
use App\MemberType;
use App\Services\MemberTypePresetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class MemberTypePresetServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_installs_system_types_and_default_preset(): void
    {
        $this->assertEqualsCanonicalizing(
            MemberType::systemCodes(),
            MemberType::where('is_system', true)->pluck('code')->all()
        );
        $this->assertSame(['ORD', 'ERM', 'FOE', 'EHR'], MemberType::membership()->ordered()->pluck('code')->all());
    }

    public function test_all_returns_the_five_presets(): void
    {
        $all = app(MemberTypePresetService::class)->all();

        $this->assertSame(['allgemein', 'sportverein', 'foerderverein', 'verband', 'kulturverein'], array_keys($all));
        foreach ($all as $key => $preset) {
            $this->assertNotEmpty($preset['name']);
            $this->assertNotEmpty($preset['types'], $key);
            foreach ($preset['types'] as $type) {
                $this->assertLessThanOrEqual(10, strlen($type['code']), $key.' '.$type['code']);
                $this->assertContains($type['kind'], ['person', 'organization']);
                $this->assertNotContains($type['code'], MemberType::systemCodes());
            }
        }
    }

    public function test_apply_without_replace_adds_missing_and_keeps_existing(): void
    {
        MemberType::where('code', 'ORD')->first()->update(['annual_fee' => 99]);

        app(MemberTypePresetService::class)->apply('sportverein');

        $this->assertEquals(99, MemberType::where('code', 'ORD')->value('annual_fee'));
        $this->assertTrue(MemberType::where('code', 'ERW')->exists());
        $this->assertTrue(MemberType::where('code', 'JUG')->exists());
        // vorhandene Typen bleiben (EHR existiert in beiden Vorlagen, wird nicht doppelt angelegt)
        $this->assertSame(1, MemberType::where('code', 'EHR')->count());
    }

    public function test_apply_with_replace_deletes_unused_and_deactivates_used_types(): void
    {
        Member::forceCreate([
            'mitgliedsstatus' => 'ERM', 'kurzname' => 'x', 'firma' => null,
            'strasse' => 's', 'plz' => '1', 'ort' => 'o', 'status' => 'd', 'approved' => true,
        ]);

        app(MemberTypePresetService::class)->apply('verband', true);

        $this->assertSame(
            ['UKL', 'UGR', 'PER', 'STARTUP', 'KOOP', 'EHR'],
            MemberType::selectable()->ordered()->pluck('code')->all()
        );
        $this->assertFalse(MemberType::where('code', 'ORD')->exists(), 'ungenutzte Art wird gelöscht');
        $this->assertFalse((bool) MemberType::where('code', 'ERM')->value('active'), 'benutzte Art wird deaktiviert');
        $this->assertTrue(MemberType::where('code', 'ERM')->exists());
        $this->assertSame(3, MemberType::where('is_system', true)->count());

        $startup = MemberType::where('code', 'STARTUP')->first();
        $this->assertSame('UKL', $startup->converts_to_code);
        $this->assertSame(24, $startup->converts_after_months);
        $this->assertFalse($startup->prorate_first_year);
        $this->assertFalse(MemberType::where('code', 'KOOP')->value('billable'));
    }

    public function test_apply_is_idempotent(): void
    {
        $service = app(MemberTypePresetService::class);
        $service->apply('kulturverein');
        $before = MemberType::count();
        $service->apply('kulturverein');

        $this->assertSame($before, MemberType::count());
    }

    public function test_unknown_preset_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);
        app(MemberTypePresetService::class)->apply('gibt-es-nicht');
    }

    public function test_artisan_command(): void
    {
        $this->artisan('vereinswerk:member-types', ['preset' => 'foerderverein', '--replace' => true])->assertSuccessful();

        $this->assertSame(['MIT', 'FOF', 'EHR'], MemberType::selectable()->ordered()->pluck('code')->all());
        $this->artisan('vereinswerk:member-types', ['preset' => 'nope'])->assertFailed();
    }
}
