<?php

namespace Tests\Feature;

use App\MemberType;
use App\Services\SetupService;
use App\Setting;
use App\Support\MailSettings;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SetupWizardTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'testtoken1234567890abcdefghijkl';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        config(['setup.token' => self::TOKEN]);
    }

    private function authorize(): void
    {
        $this->get('/setup?token='.self::TOKEN)->assertRedirect('/setup');
    }

    private function user(): User
    {
        return User::forceCreate(['name' => 'Alt', 'email' => 'alt@example.org', 'password' => bcrypt('x')]);
    }

    // ------------------------------------------------------------------
    // Zugriff und Sperre
    // ------------------------------------------------------------------

    public function test_without_token_setup_is_forbidden(): void
    {
        $this->get('/setup')->assertForbidden();
        $this->get('/setup/club')->assertForbidden();
        $this->post('/setup/club', ['club_name' => 'X'])->assertForbidden();
    }

    public function test_wrong_token_is_forbidden_and_does_not_authorize(): void
    {
        $this->get('/setup?token=falsch')->assertForbidden();
        $this->get('/setup')->assertForbidden();
    }

    public function test_unconfigured_or_short_token_never_matches(): void
    {
        config(['setup.token' => null]);
        $this->get('/setup?token=')->assertForbidden();
        config(['setup.token' => 'kurz']);
        $this->get('/setup?token=kurz')->assertForbidden();
    }

    public function test_valid_token_is_moved_to_session_and_removed_from_url(): void
    {
        $this->get('/setup?token='.self::TOKEN)->assertRedirect('/setup');
        $this->get('/setup')->assertOk()->assertSee('Willkommen bei Vereinswerk')->assertSee('Systemcheck');
    }

    public function test_local_environment_without_users_needs_no_token(): void
    {
        $this->app['env'] = 'local';
        config(['setup.token' => null]);

        $this->get('/setup')->assertOk();

        // sobald Benutzer existieren, ist /setup auch lokal zu
        $this->user();
        $this->flushSession();
        $this->get('/setup')->assertNotFound();
    }

    public function test_existing_users_lock_setup_even_with_token(): void
    {
        $this->user();

        $this->get('/setup?token='.self::TOKEN)->assertNotFound();
        $this->get('/login')->assertOk();
    }

    public function test_completed_setup_is_permanently_locked(): void
    {
        app(SetupService::class)->markCompleted();

        $this->get('/setup?token='.self::TOKEN)->assertRedirect('/login');
        $this->post('/setup/club', ['club_name' => 'X'])->assertRedirect('/login');
    }

    public function test_migration_marks_existing_installations_as_completed(): void
    {
        $this->assertNull(Setting::value(SetupService::COMPLETED_KEY));
        $this->user();

        $migration = require database_path('migrations/2026_12_16_100000_mark_existing_installations_as_set_up.php');
        $migration->up();
        $migration->up(); // idempotent

        $this->assertNotNull(Setting::value(SetupService::COMPLETED_KEY));
        $this->assertSame(1, Setting::where('attribut', SetupService::COMPLETED_KEY)->count());
    }

    public function test_migration_leaves_fresh_installation_open(): void
    {
        $migration = require database_path('migrations/2026_12_16_100000_mark_existing_installations_as_set_up.php');
        $migration->up();

        $this->assertNull(Setting::value(SetupService::COMPLETED_KEY));
    }

    // ------------------------------------------------------------------
    // Redirect-Middleware
    // ------------------------------------------------------------------

    public function test_unconfigured_instance_redirects_all_web_routes(): void
    {
        $this->get('/login')->assertRedirect('/setup-required');
        $this->get('/')->assertRedirect('/setup-required');
        $this->get('/createMember')->assertRedirect('/setup-required');
        $this->get('/home')->assertRedirect('/setup-required');

        $this->get('/setup-required')->assertOk()->assertSee('noch nicht eingerichtet')->assertSee('Einrichtungslink');
    }

    public function test_health_route_is_not_redirected(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_local_environment_redirects_straight_to_setup(): void
    {
        $this->app['env'] = 'local';

        $this->get('/login')->assertRedirect('/setup');
    }

    public function test_existing_installation_is_untouched(): void
    {
        $this->user();

        $this->get('/login')->assertOk();
        $this->get('/setup-required')->assertRedirect('/login');
    }

    public function test_access_key_gate_does_not_block_setup(): void
    {
        config(['app.access_key' => 'geheim']);

        $this->get('/setup?token='.self::TOKEN)->assertRedirect('/setup');
        $this->get('/setup')->assertOk();
    }

    // ------------------------------------------------------------------
    // Ablauf
    // ------------------------------------------------------------------

    public function test_steps_cannot_be_skipped(): void
    {
        $this->authorize();

        $this->get('/setup/admin')->assertRedirect('/setup/welcome');
        $this->post('/setup/admin', ['name' => 'A', 'email' => 'a@example.org', 'password' => 'langespasswort1', 'password_confirmation' => 'langespasswort1'])
            ->assertRedirect('/setup/welcome');
        $this->assertSame(0, User::count());
    }

    public function test_club_step_validates_and_saves(): void
    {
        $this->authorize();
        $this->post('/setup/welcome')->assertRedirect('/setup/club');

        $this->post('/setup/club', ['club_name' => '', 'club_iban' => 'DE00 1234', 'club_email' => 'kaputt'])
            ->assertSessionHasErrors(['club_name', 'club_iban', 'club_email']);

        $this->post('/setup/club', [
            'club_name' => 'Sportverein Musterstadt e.V.',
            'club_short_name' => 'SV Muster',
            'club_tagline' => 'Sport für alle',
            'club_address' => 'Hauptstraße 1',
            'club_code' => '12345 Musterstadt',
            'club_email' => 'info@example.org',
            'club_website' => 'www.example.org',
            'club_gericht' => 'Amtsgericht Musterstadt VR 1',
            'board' => ['Erika Mustermann (Vorsitz)', '', 'Max Muster (Kasse)'],
            'club_iban' => 'de02120300000000202051',
            'club_bic' => 'byladem1001',
            'club_bank' => 'Musterbank',
        ])->assertSessionHasNoErrors()->assertRedirect('/setup/appearance');

        $this->assertSame('Sportverein Musterstadt e.V.', Setting::value('club_name'));
        $this->assertSame('SV Muster', Setting::value('club_short_name'));
        $this->assertSame('https://www.example.org', Setting::value('club_website'));
        $this->assertSame('DE02 1203 0000 0000 2020 51', Setting::value('club_iban'));
        $this->assertSame('BYLADEM1001', Setting::value('club_bic'));
        $this->assertSame('Erika Mustermann (Vorsitz)', Setting::value('club_vorstand1'));
        $this->assertSame('Max Muster (Kasse)', Setting::value('club_vorstand2'));
        $this->assertNull(Setting::value('club_vorstand3'));

        // Eingaben bleiben beim Zurückkehren erhalten
        $this->get('/setup/club')->assertOk()->assertSee('Sportverein Musterstadt e.V.')->assertSee('Max Muster (Kasse)');
    }

    public function test_back_button_keeps_unvalidated_draft_in_session(): void
    {
        $this->authorize();
        $this->post('/setup/welcome');

        $this->post('/setup/club', ['back' => '1', 'club_name' => 'Entwurf e.V.', 'club_iban' => 'unfertig'])
            ->assertRedirect('/setup/welcome');
        $this->assertNull(Setting::value('club_name'));

        $this->get('/setup/club')->assertOk()->assertSee('Entwurf e.V.')->assertSee('unfertig');
    }

    public function test_full_run_creates_admin_and_locks_setup(): void
    {
        Mail::fake();
        $this->authorize();

        $this->post('/setup/welcome')->assertRedirect('/setup/club');
        $this->post('/setup/club', ['club_name' => 'Kulturverein Test'])->assertRedirect('/setup/appearance');

        $this->post('/setup/appearance', [
            'preset' => 'wald', 'sidebar_style' => 'gradient', 'radius' => 'normal',
            'logo' => UploadedFile::fake()->image('logo.png', 80, 80),
        ])->assertSessionHasNoErrors()->assertRedirect('/setup/types');
        $this->assertSame('wald', Setting::value('theme_preset'));
        $this->assertNotNull(Setting::value('club_logo_path'));

        $this->get('/setup/types')->assertOk()->assertSee('Sportverein')->assertSee('Jugendliche');
        $this->post('/setup/types', ['preset' => 'gibt-es-nicht'])->assertSessionHasErrors('preset');
        $this->post('/setup/types', ['preset' => 'sportverein'])->assertRedirect('/setup/mail');
        $this->assertSame(['ERW', 'JUG', 'FAM', 'PAS', 'EHR'], MemberType::membership()->ordered()->pluck('code')->all());
        $this->assertFalse(MemberType::where('code', 'ORD')->exists());

        $this->post('/setup/mail', ['skip' => '1'])->assertRedirect('/setup/admin');
        $this->assertNull(Setting::value('mail_host'));

        $this->post('/setup/admin', ['name' => 'Anna Admin', 'email' => 'anna@example.org', 'password' => 'kurz', 'password_confirmation' => 'kurz'])
            ->assertSessionHasErrors('password');
        $this->post('/setup/admin', ['name' => 'Anna Admin', 'email' => 'anna@example.org', 'password' => 'langespasswort1', 'password_confirmation' => 'anders'])
            ->assertSessionHasErrors('password');
        $this->assertSame(0, User::count());

        $this->post('/setup/admin', ['name' => 'Anna Admin', 'email' => 'anna@example.org', 'password' => 'langespasswort1', 'password_confirmation' => 'langespasswort1'])
            ->assertSessionHasNoErrors()->assertRedirect('/setup/done');

        $user = User::firstOrFail();
        $this->assertTrue($user->is_finanzwart);
        $this->assertTrue(password_verify('langespasswort1', $user->password));
        $this->assertNotNull($user->email_verified_at);

        // Die Einrichtung ist erst mit "abschließen" beendet; bis dahin bleibt der Assistent für diese Session nutzbar.
        $this->assertNull(Setting::value(SetupService::COMPLETED_KEY));
        $this->get('/setup/done')->assertOk()->assertSee('Kulturverein Test')->assertSee('anna@example.org')->assertSee('Jugendliche');

        $this->post('/setup/finish')->assertOk()->assertSee('ist eingerichtet')->assertSee('Zum Dashboard');
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull(Setting::value(SetupService::COMPLETED_KEY));

        // dauerhaft gesperrt – auch mit gültigem Token und angemeldet
        $this->get('/setup?token='.self::TOKEN)->assertRedirect('/login');
        $this->post('/setup/club', ['club_name' => 'Hijack'])->assertRedirect('/login');
        $this->assertSame('Kulturverein Test', Setting::value('club_name'));
        $this->get('/home')->assertOk();
    }

    public function test_second_admin_cannot_be_created_through_setup(): void
    {
        $this->authorize();
        foreach (['welcome', 'club' => ['club_name' => 'X'], 'appearance' => ['preset' => 'ozean', 'sidebar_style' => 'gradient', 'radius' => 'normal'], 'types' => ['preset' => 'allgemein'], 'mail' => ['skip' => 1]] as $k => $v) {
            is_string($k) ? $this->post('/setup/'.$k, $v) : $this->post('/setup/'.$v);
        }
        $this->post('/setup/admin', ['name' => 'A', 'email' => 'a@example.org', 'password' => 'langespasswort1', 'password_confirmation' => 'langespasswort1'])
            ->assertRedirect('/setup/done');

        // ein Benutzer von außen (z. B. parallel angelegt) sperrt den Assistenten sofort
        User::forceCreate(['name' => 'Fremd', 'email' => 'fremd@example.org', 'password' => bcrypt('x')]);
        $this->post('/setup/admin', ['name' => 'B', 'email' => 'b@example.org', 'password' => 'langespasswort1', 'password_confirmation' => 'langespasswort1'])
            ->assertNotFound();
        $this->assertSame(2, User::count());
    }

    public function test_admin_step_updates_own_account_when_revisited(): void
    {
        $this->authorize();
        foreach (['welcome', 'club' => ['club_name' => 'X'], 'appearance' => ['preset' => 'ozean', 'sidebar_style' => 'gradient', 'radius' => 'normal'], 'types' => ['preset' => 'allgemein'], 'mail' => ['skip' => 1]] as $k => $v) {
            is_string($k) ? $this->post('/setup/'.$k, $v) : $this->post('/setup/'.$v);
        }
        $this->post('/setup/admin', ['name' => 'A', 'email' => 'a@example.org', 'password' => 'langespasswort1', 'password_confirmation' => 'langespasswort1']);
        $this->post('/setup/admin', ['name' => 'A2', 'email' => 'a2@example.org'])->assertRedirect('/setup/done');

        $this->assertSame(1, User::count());
        $this->assertSame('a2@example.org', User::first()->email);
        $this->assertTrue(password_verify('langespasswort1', User::first()->password));
    }

    // ------------------------------------------------------------------
    // E-Mail
    // ------------------------------------------------------------------

    private function advanceToMail(): void
    {
        $this->authorize();
        $this->post('/setup/welcome');
        $this->post('/setup/club', ['club_name' => 'Mailverein']);
        $this->post('/setup/appearance', ['preset' => 'ozean', 'sidebar_style' => 'gradient', 'radius' => 'normal']);
        $this->post('/setup/types', ['preset' => 'allgemein']);
    }

    public function test_smtp_password_is_stored_encrypted_and_applied_to_config(): void
    {
        $this->advanceToMail();

        $this->post('/setup/mail', ['host' => '', 'port' => 'abc', 'from_address' => 'nein'])
            ->assertSessionHasErrors(['host', 'port', 'from_address']);

        $this->post('/setup/mail', [
            'host' => 'smtp.example.org', 'port' => '465', 'encryption' => 'ssl',
            'username' => 'verein', 'password' => 'Ge$heim-123', 'from_address' => 'verein@example.org', 'from_name' => 'Mailverein',
        ])->assertSessionHasNoErrors()->assertRedirect('/setup/admin');

        $stored = Setting::value('mail_password_enc');
        $this->assertNotNull($stored);
        $this->assertStringNotContainsString('Ge$heim-123', $stored);
        $this->assertSame('Ge$heim-123', Crypt::decryptString($stored));
        $this->assertSame('smtp.example.org', Setting::value('mail_host'));
        $this->assertSame('smtp', Setting::value('mail_mailer'));
        $this->assertNull(Setting::where('attribut', 'like', '%password%')->where('wert', 'like', '%Ge$heim%')->first());

        // Laufzeit-Konfiguration (wie beim Booten)
        config(['mail.default' => 'log', 'mail.mailers.smtp.host' => 'x', 'mail.mailers.smtp.password' => null]);
        MailSettings::applyStored();
        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtp.example.org', config('mail.mailers.smtp.host'));
        $this->assertSame(465, config('mail.mailers.smtp.port'));
        $this->assertSame('smtps', config('mail.mailers.smtp.scheme'));
        $this->assertSame('verein', config('mail.mailers.smtp.username'));
        $this->assertSame('Ge$heim-123', config('mail.mailers.smtp.password'));
        $this->assertSame('verein@example.org', config('mail.from.address'));

        // Passwortfeld leer lassen = unverändert
        $this->get('/setup/mail')->assertOk()->assertDontSee('Ge$heim-123', false)->assertSee('gespeichert, leer lassen');
        $this->post('/setup/mail', ['host' => 'smtp2.example.org', 'port' => '587', 'encryption' => 'tls', 'from_address' => 'verein@example.org']);
        $this->assertSame('Ge$heim-123', MailSettings::password());
    }

    public function test_test_mail_sends_with_given_values_and_reports_errors(): void
    {
        $this->advanceToMail();
        Mail::fake();

        $this->postJson('/setup/mail/test', ['host' => 'smtp.example.org', 'port' => '587', 'from_address' => 'verein@example.org'])
            ->assertStatus(422)->assertJsonPath('ok', false);

        $this->postJson('/setup/mail/test', [
            'host' => 'smtp.example.org', 'port' => '587', 'encryption' => 'tls', 'from_address' => 'verein@example.org', 'test_recipient' => 'ich@example.org',
        ])->assertOk()->assertJsonPath('ok', true);

        // Die Testmail speichert nichts
        $this->assertNull(Setting::value('mail_host'));
        $this->assertNotSame('smtp.example.org', config('mail.mailers.smtp.host'));
    }

    public function test_test_mail_failure_returns_readable_message(): void
    {
        $this->advanceToMail();

        // Unerreichbarer Port: der Versand scheitert schnell, die Antwort enthält eine Fehlermeldung
        $this->postJson('/setup/mail/test', [
            'host' => '127.0.0.1', 'port' => '1', 'encryption' => 'none', 'from_address' => 'verein@example.org', 'test_recipient' => 'ich@example.org',
        ])->assertStatus(422)->assertJsonPath('ok', false)->assertJsonStructure(['message']);
    }

    public function test_system_settings_store_mail_in_database(): void
    {
        $admin = $this->user();

        $this->actingAs($admin)->post('/systemSettings', [
            'mail_mailer' => 'smtp', 'mail_host' => 'mail.example.org', 'mail_port' => '587', 'mail_encryption' => 'tls',
            'mail_username' => 'u', 'mail_password' => 'pw-12345', 'mail_from_address' => 'a@example.org', 'mail_from_name' => 'Verein',
            'mail_status_report_scope' => 'invoices',
        ])->assertRedirect();

        $this->assertSame('mail.example.org', Setting::value('mail_host'));
        $this->assertSame('pw-12345', MailSettings::password());
        $this->assertNotSame('pw-12345', Setting::value('mail_password_enc'));
        $this->actingAs($admin)->get('/systemSettings')->assertOk()->assertSee('mail.example.org')->assertDontSee('pw-12345');
    }

    // ------------------------------------------------------------------
    // Hilfen
    // ------------------------------------------------------------------

    public function test_iban_normalisation(): void
    {
        $this->assertSame('DE02120300000000202051', SetupService::normalizeIban('DE02 1203 0000 0000 2020 51'));
        $this->assertSame('DE02 1203 0000 0000 2020 51', SetupService::formatIban('DE02120300000000202051'));
        $this->assertNull(SetupService::normalizeIban('DE02 1203 0000 0000 2020 52'));
        $this->assertNull(SetupService::normalizeIban('kaputt'));
    }

    public function test_welcome_checks_report_state(): void
    {
        $checks = collect(app(SetupService::class)->checks())->keyBy('key');

        $this->assertTrue($checks['db']['ok']);
        $this->assertTrue($checks['migrations']['ok']);
        $this->assertFalse($checks['storage_link']['blocking']);
    }

    public function test_register_route_is_not_open_to_strangers(): void
    {
        $this->user();

        $this->get('/register')->assertRedirect('/login');
        $this->post('/register', ['name' => 'Eve', 'email' => 'eve@example.org', 'password' => 'langespasswort1', 'password_confirmation' => 'langespasswort1'])
            ->assertRedirect('/login');
        $this->assertSame(1, User::count());
    }
}
