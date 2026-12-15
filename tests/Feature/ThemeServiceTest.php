<?php

namespace Tests\Feature;

use App\Services\ThemeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;
use Tests\TestCase;

class ThemeServiceTest extends TestCase
{
    use RefreshDatabase;

    private function themes(): ThemeService
    {
        return app(ThemeService::class);
    }

    public function test_there_are_at_least_eight_valid_presets(): void
    {
        $presets = $this->themes()->presets();

        $this->assertGreaterThanOrEqual(8, count($presets));
        $this->assertArrayHasKey('ozean', $presets);
        foreach ($presets as $id => $preset) {
            $this->assertNotEmpty($preset['name'], $id);
            $this->assertContains($preset['sidebar_style'], array_keys(ThemeService::SIDEBAR_STYLES), $id);
            $this->assertEqualsCanonicalizing(array_keys(ThemeService::TOKENS), array_keys($preset['colors']), $id);
            foreach ($preset['colors'] as $token => $hex) {
                $this->assertMatchesRegularExpression('/^#[0-9A-F]{6}$/', $hex, "$id.$token");
            }
        }
    }

    public function test_ozean_matches_the_original_look(): void
    {
        $c = $this->themes()->presets()['ozean']['colors'];

        $this->assertSame('#2F277E', $c['ink']);
        $this->assertSame('#2C67AE', $c['deep']);
        $this->assertSame('#469DDD', $c['bright']);
    }

    public function test_all_presets_pass_wcag_aa(): void
    {
        foreach ($this->themes()->presets() as $id => $preset) {
            foreach ($this->themes()->contrastChecks($preset['colors']) as $check) {
                $this->assertTrue($check['ok'], "$id: {$check['label']} nur {$check['ratio']}:1");
            }
        }
    }

    public function test_contrast_ratio(): void
    {
        $this->assertEqualsWithDelta(21.0, $this->themes()->contrastRatio('#000000', '#FFFFFF'), 0.01);
        $this->assertEqualsWithDelta(1.0, $this->themes()->contrastRatio('#336699', '#336699'), 0.001);
        // Reihenfolge der Argumente ist egal
        $this->assertEqualsWithDelta(
            $this->themes()->contrastRatio('#2C67AE', '#FFFFFF'),
            $this->themes()->contrastRatio('#FFFFFF', '#2C67AE'),
            0.0001
        );
    }

    /** @dataProvider baseColors */
    public function test_derivation_from_base_colors_is_complete_and_readable(string $primary, ?string $accent): void
    {
        $colors = $this->themes()->fromBaseColors($primary, $accent);

        $this->assertEqualsCanonicalizing(array_keys(ThemeService::TOKENS), array_keys($colors));
        foreach ($this->themes()->contrastChecks($colors) as $check) {
            $this->assertTrue($check['ok'], "$primary: {$check['label']} nur {$check['ratio']}:1");
        }
    }

    public static function baseColors(): array
    {
        return [
            'blau' => ['#2C67AE', null],
            'gelb (zu hell)' => ['#FFE000', '#FFFF00'],
            'weiss' => ['#FFFFFF', null],
            'schwarz' => ['#000000', '#000000'],
            'grau' => ['#808080', null],
            'kurzform' => ['#3a8', '#f80'],
            'rot mit akzent' => ['#E11D48', '#0EA5E9'],
        ];
    }

    public function test_derivation_keeps_dark_primary_and_uses_given_accent(): void
    {
        $colors = $this->themes()->fromBaseColors('#2C67AE', '#B45309');

        $this->assertSame('#2C67AE', $colors['deep']);
        $this->assertSame('#B45309', $colors['accent']);
        $this->assertSame($colors['ink'], $colors['sidebar_from']);
        // ink ist dunkler als deep
        $this->assertGreaterThan(
            $this->themes()->contrastRatio($colors['deep'], '#FFFFFF'),
            $this->themes()->contrastRatio($colors['ink'], '#FFFFFF')
        );
    }

    public function test_derivation_rejects_invalid_colors(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->themes()->fromBaseColors('rot');
    }

    public function test_default_state_without_settings_is_ozean(): void
    {
        $c = $this->themes()->current();

        $this->assertSame('ozean', $c['preset']);
        $this->assertSame('normal', $c['radius']);
        $this->assertSame('gradient', $c['sidebar_style']);
    }

    public function test_css_variables_output(): void
    {
        $css = $this->themes()->cssVariables();

        $this->assertStringStartsWith(':root{', $css);
        foreach (['ink', 'deep', 'bright', 'soft', 'mist', 'line', 'accent', 'sidebar-from', 'sidebar-to'] as $token) {
            $this->assertStringContainsString("--vw-$token:#", $css);
        }
        $this->assertStringContainsString('--vw-deep:#2C67AE;', $css);
    }

    public function test_save_preset_invalidates_cache_and_changes_output(): void
    {
        $before = $this->themes()->cssVariables();
        $this->assertTrue(Cache::has(ThemeService::CACHE_KEY.'.css'));

        $this->themes()->save(['preset' => 'wald', 'sidebar_style' => 'solid', 'radius' => 'rund']);

        $this->assertNotSame($before, $this->themes()->cssVariables());
        $state = $this->themes()->current();
        $this->assertSame('wald', $state['preset']);
        $this->assertSame('solid', $state['sidebar_style']);
        $this->assertSame('rund', $state['radius']);
        $this->assertStringContainsString('data-vw-sidebar="solid" data-vw-radius="rund"', $this->themes()->htmlAttributes());
    }

    public function test_save_custom_scheme_roundtrip(): void
    {
        $colors = $this->themes()->fromBaseColors('#7A1FA2', '#00796B');
        $this->themes()->save([
            'preset' => 'custom', 'colors' => $colors, 'primary' => '#7A1FA2', 'accent' => '#00796B',
            'sidebar_style' => 'light', 'radius' => 'eckig',
        ]);

        $state = $this->themes()->current();
        $this->assertSame('custom', $state['preset']);
        $this->assertSame($colors, $state['colors']);
        $this->assertSame('#7A1FA2', $state['primary']);
        $this->assertStringContainsString('--vw-accent:#00796B;', $this->themes()->cssVariables());
        $this->assertSame($colors['deep'], $this->themes()->mailColors()['deep']);
    }

    public function test_save_rejects_invalid_input(): void
    {
        foreach ([
            ['preset' => 'gibt-es-nicht'],
            ['preset' => 'ozean', 'sidebar_style' => 'neon'],
            ['preset' => 'ozean', 'radius' => 'riesig'],
            ['preset' => 'custom', 'colors' => ['deep' => 'url(javascript:x)']],
            ['preset' => 'custom', 'colors' => []],
        ] as $data) {
            try {
                $this->themes()->save($data);
                $this->fail('Erwartete InvalidArgumentException für '.json_encode($data));
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_reset_restores_default(): void
    {
        $this->themes()->save(['preset' => 'violett', 'radius' => 'rund']);
        $this->themes()->reset();

        $this->assertSame('ozean', $this->themes()->current()['preset']);
        $this->assertSame('normal', $this->themes()->current()['radius']);
    }

    public function test_export_and_import_roundtrip(): void
    {
        $this->themes()->save(['preset' => 'petrol', 'sidebar_style' => 'solid', 'radius' => 'rund']);
        $json = json_encode($this->themes()->export());

        $import = $this->themes()->parseImport($json);

        $this->assertSame('custom', $import['preset']);
        $this->assertSame($this->themes()->presets()['petrol']['colors'], $import['colors']);
        $this->assertSame('solid', $import['sidebar_style']);
        $this->assertSame('rund', $import['radius']);
    }

    public function test_import_rejects_garbage(): void
    {
        foreach (['kein json', '{"a":1}', '{"vereinswerk_theme":1,"colors":{"deep":"red"}}'] as $json) {
            try {
                $this->themes()->parseImport($json);
                $this->fail("Import hätte fehlschlagen müssen: $json");
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_color_helpers(): void
    {
        $t = $this->themes();
        $this->assertSame('#AABBCC', $t->normalizeHex('#abc'));
        $this->assertNull($t->normalizeHex('#12345'));
        $this->assertSame('#FF0000', $t->hslToHex(0, 1, 0.5));
        [$h, $s, $l] = $t->hexToHsl('#00FF00');
        $this->assertEqualsWithDelta([120.0, 1.0, 0.5], [$h, $s, $l], 0.001);
    }
}
