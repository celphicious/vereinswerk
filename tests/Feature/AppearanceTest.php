<?php

namespace Tests\Feature;

use App\Services\BrandingService;
use App\Services\MailLayoutService;
use App\Services\ThemeService;
use App\Setting;
use App\Support\Branding;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class AppearanceTest extends TestCase
{
    use RefreshDatabase;

    private const EVIL_SVG = <<<'SVG'
<?xml version="1.0"?>
<!DOCTYPE svg PUBLIC "-//W3C//DTD SVG 1.1//EN" "http://www.w3.org/Graphics/SVG/1.1/DTD/svg11.dtd">
<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 10 10" onload="alert(1)">
  <script>alert('x')</script>
  <style>@import url(http://evil.example/x.css); .a{fill:red}</style>
  <foreignObject width="10" height="10"><div xmlns="http://www.w3.org/1999/xhtml">hi</div></foreignObject>
  <set attributeName="href" to="javascript:alert(1)"/>
  <a xlink:href="javascript:alert(1)"><rect id="r" width="5" height="5" fill="#336699" onclick="alert(2)" style="fill:url(http://evil.example/f)"/></a>
  <image href="http://evil.example/track.png" width="1" height="1"/>
  <use href="#r"/>
  <circle cx="5" cy="5" r="2" fill="#ff0000" style="stroke:#000"/>
</svg>
SVG;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private ?User $admin = null;

    private function admin(): User
    {
        return $this->admin ??= User::forceCreate(['name' => 'Tester', 'email' => 'tester@example.org', 'password' => bcrypt('secret')]);
    }

    private function png(string $name = 'logo.png'): UploadedFile
    {
        return UploadedFile::fake()->image($name, 64, 64);
    }

    private function svgFile(string $content, string $name = 'logo.svg'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $content);
    }

    private function brandingPost(array $data)
    {
        return $this->actingAs($this->admin())->post(route('appearance.branding'), array_merge(['club_name' => 'Testverein e.V.'], $data));
    }

    // ---------------------------------------------------------------- Seite & Theme

    public function test_page_requires_login(): void
    {
        $this->admin(); // eingerichtete Instanz (ohne Benutzer gilt sie als "noch nicht eingerichtet")
        $this->get(route('appearance'))->assertRedirect('/login');
        $this->post(route('appearance.theme'), ['preset' => 'wald'])->assertRedirect('/login');
    }

    public function test_page_renders_gallery_and_preview(): void
    {
        $this->actingAs($this->admin())->get(route('appearance'))
            ->assertOk()
            ->assertSee('Erscheinungsbild')
            ->assertSee('vwTheme(', false)
            ->assertSee('Sonnenuntergang')
            ->assertSee('Live-Vorschau');
    }

    public function test_save_preset_changes_css_variables_in_layout_and_guest_pages(): void
    {
        $this->actingAs($this->admin())->post(route('appearance.theme'), [
            'preset' => 'wald', 'sidebar_style' => 'light', 'radius' => 'rund',
        ])->assertRedirect(route('appearance'));

        $deep = app(ThemeService::class)->presets()['wald']['colors']['deep'];

        $this->get(route('appearance'))->assertSee('--vw-deep:'.$deep, false)->assertSee('data-vw-sidebar="light"', false);

        auth()->logout();
        $this->get('/login')->assertOk()
            ->assertSee('--vw-deep:'.$deep, false)
            ->assertSee('data-vw-radius="rund"', false);
    }

    public function test_save_custom_scheme_and_reject_invalid_colors(): void
    {
        $colors = app(ThemeService::class)->fromBaseColors('#7A1FA2');
        $this->actingAs($this->admin())->post(route('appearance.theme'), [
            'preset' => 'custom', 'colors' => $colors, 'primary' => '#7A1FA2', 'accent' => $colors['accent'],
            'sidebar_style' => 'gradient', 'radius' => 'normal',
        ])->assertSessionHasNoErrors();

        $this->assertSame('custom', app(ThemeService::class)->current()['preset']);

        $bad = $colors;
        $bad['deep'] = 'red;}</style><script>alert(1)</script>';
        $this->post(route('appearance.theme'), [
            'preset' => 'custom', 'colors' => $bad, 'sidebar_style' => 'gradient', 'radius' => 'normal',
        ])->assertSessionHasErrors('colors.deep');
        $this->assertNotSame($bad['deep'], app(ThemeService::class)->current()['colors']['deep']);
    }

    public function test_reset_theme(): void
    {
        $this->actingAs($this->admin())->post(route('appearance.theme'), ['preset' => 'violett', 'sidebar_style' => 'solid', 'radius' => 'rund']);
        $this->post(route('appearance.reset'))->assertRedirect(route('appearance'));

        $this->assertSame('ozean', app(ThemeService::class)->current()['preset']);
    }

    public function test_derive_endpoint(): void
    {
        $this->actingAs($this->admin())
            ->getJson(route('appearance.derive', ['primary' => '#FFE000', 'accent' => '#6D28D9']))
            ->assertOk()
            ->assertJsonStructure(['colors' => ['ink', 'deep', 'bright', 'soft', 'mist', 'line', 'accent', 'sidebar_from', 'sidebar_to'], 'checks']);

        $this->getJson(route('appearance.derive', ['primary' => 'nope']))->assertStatus(422);
    }

    // ---------------------------------------------------------------- Branding

    public function test_texts_are_saved_and_used(): void
    {
        $this->brandingPost(['club_name' => 'Segelclub Nord', 'club_short_name' => 'SCN', 'club_tagline' => 'Törn & Kasse'])
            ->assertSessionHasNoErrors();

        $this->assertSame('Segelclub Nord', Branding::clubName());
        $this->assertSame('SCN', Branding::shortName());
        $this->assertSame('Törn & Kasse', Branding::tagline());

        $this->get('/home')->assertSee('Törn &amp; Kasse', false)->assertDontSee('Mitglieder &amp; Finanzen', false);

        $this->brandingPost(['club_tagline' => ''])->assertSessionHasNoErrors();
        $this->assertSame(Branding::DEFAULT_TAGLINE, Branding::tagline());
    }

    public function test_png_logo_upload_lands_on_public_disk_and_is_used_everywhere(): void
    {
        $this->brandingPost(['logo' => $this->png()])->assertSessionHasNoErrors();

        $path = Setting::value('club_logo_path');
        $this->assertStringStartsWith('branding/logo-', $path);
        Storage::disk('public')->assertExists($path);
        $this->assertFileDoesNotExist(public_path($path));

        $this->assertStringContainsString('/storage/'.$path, Branding::logoUrl());
        $this->assertSame(Storage::disk('public')->path($path), Branding::logoPath());
        $this->assertSame('storage/'.$path, Branding::logoPublicPath());
        $this->assertSame('image/png', Branding::faviconMime());
        $this->assertStringContainsString('/storage/'.$path, Branding::faviconUrl());
    }

    public function test_replacing_and_removing_the_logo_deletes_old_files(): void
    {
        $this->brandingPost(['logo' => $this->png()]);
        $old = Setting::value('club_logo_path');

        $this->brandingPost(['logo' => $this->png('neu.png')]);
        $new = Setting::value('club_logo_path');
        $this->assertNotSame($old, $new);
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($new);

        $this->brandingPost(['remove_logo' => '1']);
        $this->assertNull(Setting::value('club_logo_path'));
        Storage::disk('public')->assertMissing($new);
        $this->assertSame(public_path(Branding::DEFAULT_LOGO_PNG), Branding::logoPath());
    }

    public function test_svg_logo_is_sanitized_on_upload(): void
    {
        $this->brandingPost(['logo' => $this->svgFile(self::EVIL_SVG)])->assertSessionHasNoErrors();

        $stored = Storage::disk('public')->get(Setting::value('club_logo_path'));

        foreach (['<script', 'alert(', 'onload', 'onclick', 'foreignObject', '<set', 'evil.example', 'javascript:', '@import', 'DOCTYPE'] as $needle) {
            $this->assertStringNotContainsStringIgnoringCase($needle, $stored, "SVG enthält noch: $needle");
        }
        // Harmloses bleibt erhalten
        $this->assertStringContainsString('<circle', $stored);
        $this->assertStringContainsString('fill="#ff0000"', $stored);
        $this->assertStringContainsString('href="#r"', $stored);
        $this->assertSame('image/svg+xml', Branding::faviconMime());

        // PDF/E-Mail fallen bei SVG ohne PNG-Version auf das Standardlogo zurück
        $this->assertSame(public_path(Branding::DEFAULT_LOGO_PNG), Branding::logoPath());
    }

    public function test_svg_sanitizer_directly(): void
    {
        $svc = app(BrandingService::class);

        $clean = $svc->sanitizeSvg('<svg xmlns="http://www.w3.org/2000/svg"><rect width="1" height="1" style="fill:#123456"/><image href="data:image/png;base64,iVBORw0KGgo="/><image href="data:image/svg+xml;base64,AAAA"/></svg>');
        $this->assertStringContainsString('fill:#123456', $clean);
        $this->assertStringContainsString('data:image/png;base64', $clean);
        $this->assertStringNotContainsString('image/svg+xml', $clean);

        foreach (['', 'kein svg', '<html><body/></html>', '<!DOCTYPE svg [<!ENTITY x "y">]><svg xmlns="http://www.w3.org/2000/svg">&x;</svg>'] as $bad) {
            try {
                $svc->sanitizeSvg($bad);
                $this->fail('Ungültiges SVG wurde akzeptiert: '.substr($bad, 0, 30));
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_disallowed_and_fake_files_are_rejected(): void
    {
        $this->brandingPost(['logo' => UploadedFile::fake()->create('logo.php', 5)])
            ->assertSessionHas('error');
        $this->brandingPost(['logo' => UploadedFile::fake()->createWithContent('logo.png', '<?php echo 1;')])
            ->assertSessionHas('error');
        $this->brandingPost(['logo' => $this->svgFile('<html/>', 'x.svg')])
            ->assertSessionHas('error');
        $this->assertNull(Setting::value('club_logo_path'));
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_logo_larger_than_two_megabytes_is_rejected(): void
    {
        $this->brandingPost(['logo' => UploadedFile::fake()->image('big.png', 10, 10)->size(2500)])
            ->assertSessionHasErrors('logo');
        $this->assertNull(Setting::value('club_logo_path'));
    }

    public function test_separate_favicon_and_raster_logo(): void
    {
        $this->brandingPost([
            'logo' => $this->svgFile('<svg xmlns="http://www.w3.org/2000/svg"><rect width="1" height="1"/></svg>'),
            'logo_raster' => $this->png('logo-print.png'),
            'favicon' => $this->png('fav.png'),
        ])->assertSessionHasNoErrors();

        $raster = Setting::value('club_logo_raster_path');
        $this->assertSame(Storage::disk('public')->path($raster), Branding::logoPath());
        $this->assertStringContainsString(Setting::value('club_favicon_path'), Branding::faviconUrl());
        $this->assertStringContainsString('.svg', Branding::logoUrl());

        $this->get('/home')->assertSee('rel="icon" type="image/png"', false);
    }

    public function test_logo_tile_option(): void
    {
        $this->brandingPost(['club_logo_tile' => '1']);
        $this->assertTrue(Branding::logoTile());
        $this->get('/home')->assertSee('vw-brand-tile', false);

        $this->brandingPost([]);
        $this->assertFalse(Branding::logoTile());
        $this->get('/home')->assertDontSee('vw-brand-tile rounded-xl', false);
    }

    public function test_mail_header_uses_storage_logo_and_theme_color_and_embeds_it(): void
    {
        $this->brandingPost(['logo' => $this->png()]);
        app(ThemeService::class)->save(['preset' => 'bordeaux']);
        $colors = app(ThemeService::class)->mailColors();

        $service = app(MailLayoutService::class);
        $header = $service->defaultHeaderHtml();
        $this->assertStringContainsString('/storage/'.Setting::value('club_logo_path'), $header);
        $this->assertStringContainsString($colors['ink'], $header);
        $this->assertStringContainsString($colors['deep'], $service->defaultFooterHtml().$service->compose('<p>x</p>'));

        $message = (new Email())->html($header);
        $service->embedLocalImages($message);
        $this->assertStringContainsString('cid:', (string) $message->getHtmlBody());
        $this->assertCount(1, $message->getAttachments());
    }
}
