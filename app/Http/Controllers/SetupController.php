<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetupAccess;
use App\MemberType;
use App\Services\BrandingService;
use App\Services\MemberTypePresetService;
use App\Services\SetupService;
use App\Services\ThemeService;
use App\Setting;
use App\Support\Branding;
use App\Support\MailSettings;
use App\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * Web-Setup-Assistent (/setup): Verein, Erscheinungsbild, Mitgliedsarten, E-Mail-Versand und erster Admin.
 *
 * Alles wird in der Datenbank (settings, member_types, users) abgelegt – nie in der .env, damit der Assistent
 * auch im Docker-Betrieb funktioniert. Zugriff und Sperre: siehe Middleware SetupAccess.
 */
class SetupController extends Controller
{
    /** Schritt-Schlüssel => Titel (Reihenfolge = Ablauf). */
    public const STEPS = [
        'welcome' => 'Willkommen',
        'club' => 'Verein',
        'appearance' => 'Erscheinungsbild',
        'types' => 'Mitgliedsarten',
        'mail' => 'E-Mail',
        'admin' => 'Admin-Konto',
        'done' => 'Fertig',
    ];

    public function __construct(private readonly SetupService $setup)
    {
    }

    /** Hinweisseite für nicht eingerichtete Instanzen (ohne Token kein Zugriff auf den Assistenten). */
    public function required()
    {
        if ($this->setup->isCompleted() || $this->setup->hasUsers()) {
            return redirect('/login');
        }

        return view('setup.required');
    }

    public function show(Request $request, string $step = 'welcome')
    {
        $index = $this->indexOf($step);
        $max = (int) $request->session()->get('setup.max', -1);
        if ($index > $max + 1) {
            return redirect()->route('setup.step', array_keys(self::STEPS)[$max + 1]);
        }
        if ($step === 'done' && ! $this->wizardAdmin($request)) {
            return redirect()->route('setup.step', 'admin');
        }

        return view('setup.steps.'.$step, ['steps' => self::STEPS, 'step' => $step, 'index' => $index] + $this->dataFor($request, $step));
    }

    public function store(Request $request, string $step): RedirectResponse
    {
        $index = $this->indexOf($step);
        if ($step === 'done') {
            abort(404);
        }
        $keys = array_keys(self::STEPS);

        if ($request->has('back')) {
            $this->storeDraft($request, $step);

            return redirect()->route('setup.step', $keys[max(0, $index - 1)]);
        }

        $max = (int) $request->session()->get('setup.max', -1);
        if ($index > $max + 1) {
            return redirect()->route('setup.step', $keys[$max + 1]);
        }

        $result = match ($step) {
            'welcome' => $this->saveWelcome(),
            'club' => $this->saveClub($request),
            'appearance' => $this->saveAppearance($request),
            'types' => $this->saveTypes($request),
            'mail' => $this->saveMail($request),
            'admin' => $this->saveAdmin($request),
        };
        if ($result instanceof RedirectResponse) {
            return $result;
        }

        $request->session()->forget('setup.draft.'.$step);
        $request->session()->put('setup.max', max($max, $index));

        return redirect()->route('setup.step', $keys[$index + 1]);
    }

    // ------------------------------------------------------------------
    // Daten je Schritt (für die Views)
    // ------------------------------------------------------------------

    private function dataFor(Request $request, string $step): array
    {
        $draft = (array) $request->session()->get('setup.draft.'.$step, []);

        return match ($step) {
            'welcome' => $this->welcomeData(),
            'club' => ['values' => array_replace($this->setup->clubValues(), $draft)],
            'appearance' => [
                'current' => app(ThemeService::class)->current(),
                'clubName' => Branding::clubName(),
                'tagline' => Branding::tagline(),
                'logoUrl' => Branding::hasCustomLogo() ? Branding::logoUrl() : null,
                'logoTile' => Branding::logoTile(),
            ],
            'types' => $this->typesData($request, $draft),
            'mail' => $this->mailData($draft),
            'admin' => $this->adminData($request, $draft),
            'done' => $this->doneData($request),
        };
    }

    private function welcomeData(): array
    {
        $checks = $this->setup->checks();

        return ['checks' => $checks, 'ok' => $this->setup->checksPass($checks)];
    }

    private function typesData(Request $request, array $draft): array
    {
        $presets = app(MemberTypePresetService::class)->all();
        $selected = $draft['preset'] ?? $request->session()->get('setup.preset') ?? array_key_first($presets);

        return ['presets' => $presets, 'selected' => $selected];
    }

    private function mailData(array $draft): array
    {
        $current = MailSettings::current();
        $values = array_replace([
            'host' => $current['mailer'] === 'smtp' || MailSettings::isStored() ? $current['host'] : '',
            'port' => $current['port'] ?: '587',
            'encryption' => $current['encryption'] ?: 'tls',
            'username' => $current['username'],
            'from_address' => $current['from_address'],
            'from_name' => Setting::value('mail_from_name') ?? Branding::clubName(),
            'test_recipient' => Setting::value('club_email', ''),
        ], $draft);
        // Platzhalter aus der .env-Vorlage nicht als echte Werte anzeigen
        foreach (['host' => ['127.0.0.1', 'smtp.mailgun.org'], 'from_address' => ['hello@example.com'], 'username' => ['null']] as $field => $dummies) {
            if (in_array($values[$field], $dummies, true) && ! MailSettings::isStored()) {
                $values[$field] = '';
            }
        }

        return [
            'values' => $values,
            'hasPassword' => MailSettings::hasPassword(),
            'storedMailer' => MailSettings::isStored() ? MailSettings::current()['mailer'] : null,
            'effectiveMailer' => config('mail.default'),
        ];
    }

    private function adminData(Request $request, array $draft): array
    {
        $admin = $this->wizardAdmin($request);

        return [
            'values' => array_replace(['name' => $admin?->name, 'email' => $admin?->email], $draft),
            'adminExists' => $admin !== null,
        ];
    }

    private function doneData(Request $request): array
    {
        $types = MemberType::query()->membership()->where('active', true)->ordered()->get(['code', 'name', 'annual_fee']);
        $mail = MailSettings::isStored() ? MailSettings::current() : null;

        return [
            'club' => Branding::clubName(),
            'admin' => $this->wizardAdmin($request),
            'types' => $types,
            'mail' => $mail,
            'effectiveMailer' => config('mail.default'),
            'local' => app()->environment('local'),
        ];
    }

    // ------------------------------------------------------------------
    // Speichern je Schritt
    // ------------------------------------------------------------------

    private function saveWelcome(): ?RedirectResponse
    {
        if (! $this->setup->checksPass()) {
            return redirect()->route('setup.step', 'welcome')
                ->with('error', 'Bitte zuerst die markierten Probleme beheben und die Seite neu laden.');
        }

        return null;
    }

    private function saveClub(Request $request): ?RedirectResponse
    {
        $request->merge([
            'club_iban' => ($iban = trim((string) $request->input('club_iban'))) === '' ? null : (SetupService::normalizeIban($iban) ?? $iban),
            'club_website' => $this->normalizeUrl($request->input('club_website')),
        ]);

        $data = $request->validate([
            'club_name' => ['required', 'string', 'max:120'],
            'club_short_name' => ['nullable', 'string', 'max:40'],
            'club_tagline' => ['nullable', 'string', 'max:80'],
            'club_address' => ['nullable', 'string', 'max:120'],
            'club_code' => ['nullable', 'string', 'max:120'],
            'club_email' => ['nullable', 'email', 'max:120'],
            'club_phone' => ['nullable', 'string', 'max:40'],
            'club_website' => ['nullable', 'url', 'max:200'],
            'club_gericht' => ['nullable', 'string', 'max:120'],
            'club_steuernr' => ['nullable', 'string', 'max:40'],
            'club_ustid' => ['nullable', 'string', 'max:20'],
            'board' => ['nullable', 'array', 'max:5'],
            'board.*' => ['nullable', 'string', 'max:120'],
            'club_bank' => ['nullable', 'string', 'max:80'],
            'club_iban' => ['nullable', 'string', function ($attr, $value, $fail) {
                if ($value !== null && SetupService::normalizeIban($value) === null) {
                    $fail('Die IBAN ist ungültig (Prüfziffer stimmt nicht).');
                }
            }],
            'club_bic' => ['nullable', 'regex:/^[A-Za-z]{6}[A-Za-z0-9]{2}([A-Za-z0-9]{3})?$/'],
        ], [
            'club_name.required' => 'Bitte den Vereinsnamen angeben.',
            'club_email.email' => 'Bitte eine gültige E-Mail-Adresse angeben.',
            'club_website.url' => 'Bitte eine gültige Webadresse angeben (z. B. https://www.example.org).',
            'club_bic.regex' => 'Die BIC ist ungültig (8 oder 11 Zeichen).',
        ]);

        if (! empty($data['club_iban'])) {
            $data['club_iban'] = SetupService::formatIban(SetupService::normalizeIban($data['club_iban']));
        }
        if (! empty($data['club_bic'])) {
            $data['club_bic'] = strtoupper($data['club_bic']);
        }

        $this->setup->saveClub($data, app(BrandingService::class));

        return null;
    }

    private function saveAppearance(Request $request): ?RedirectResponse
    {
        $hex = ['required', 'regex:/^#[0-9a-fA-F]{6}$/'];
        $data = $request->validate([
            'preset' => ['required', 'string', 'max:40'],
            'sidebar_style' => ['required', 'in:'.implode(',', array_keys(ThemeService::SIDEBAR_STYLES))],
            'radius' => ['required', 'in:'.implode(',', array_keys(ThemeService::RADII))],
            'primary' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'accent' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'colors' => ['nullable', 'array'],
            'colors.*' => $hex,
            'logo' => ['nullable', 'file', 'max:'.BrandingService::MAX_KB],
            'club_logo_tile' => ['nullable', 'boolean'],
            'remove_logo' => ['nullable', 'boolean'],
        ], [
            'logo.max' => 'Das Logo darf höchstens 2 MB groß sein.',
        ]);

        try {
            app(ThemeService::class)->save($data);
            $branding = app(BrandingService::class);
            $branding->saveTexts(['club_logo_tile' => $request->boolean('club_logo_tile')]);
            if ($request->boolean('remove_logo')) {
                $branding->remove('logo');
            }
            if ($request->hasFile('logo')) {
                $branding->storeLogo($request->file('logo'));
            }
        } catch (InvalidArgumentException $e) {
            return redirect()->route('setup.step', 'appearance')->with('error', $e->getMessage())->withInput();
        }

        return null;
    }

    private function saveTypes(Request $request): ?RedirectResponse
    {
        $presets = app(MemberTypePresetService::class);
        $data = $request->validate(['preset' => ['required', Rule::in(array_keys($presets->all()))]], [
            'preset.required' => 'Bitte eine Vorlage auswählen.',
            'preset.in' => 'Unbekannte Vorlage.',
        ]);

        $presets->apply($data['preset'], replace: true);
        $request->session()->put('setup.preset', $data['preset']);

        return null;
    }

    private function saveMail(Request $request): ?RedirectResponse
    {
        if ($request->boolean('skip')) {
            $request->session()->put('setup.mail_skipped', true);

            return null;
        }

        $data = $this->validateMail($request);
        $password = $request->filled('password') ? (string) $request->input('password') : null;
        MailSettings::save($data + ['mailer' => 'smtp'], $password);
        $request->session()->forget('setup.mail_skipped');

        return null;
    }

    private function validateMail(Request $request): array
    {
        return $request->validate([
            'host' => ['required', 'string', 'max:255'],
            'port' => ['required', 'integer', 'between:1,65535'],
            'encryption' => ['nullable', 'in:tls,ssl,none'],
            'username' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:255'],
            'from_address' => ['required', 'email', 'max:255'],
            'from_name' => ['nullable', 'string', 'max:255'],
        ], [
            'host.required' => 'Bitte den SMTP-Server angeben (oder den Schritt überspringen).',
            'port.required' => 'Bitte den Port angeben.',
            'port.integer' => 'Der Port muss eine Zahl sein.',
            'from_address.required' => 'Bitte eine Absenderadresse angeben.',
            'from_address.email' => 'Die Absenderadresse ist keine gültige E-Mail-Adresse.',
        ]);
    }

    private function saveAdmin(Request $request): ?RedirectResponse
    {
        $existing = $this->wizardAdmin($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($existing?->id)],
            'password' => [$existing ? 'nullable' : 'required', 'string', 'min:10', 'confirmed'],
        ], [
            'name.required' => 'Bitte den Namen angeben.',
            'email.required' => 'Bitte die E-Mail-Adresse angeben.',
            'email.email' => 'Bitte eine gültige E-Mail-Adresse angeben.',
            'email.unique' => 'Diese E-Mail-Adresse ist bereits vergeben.',
            'password.required' => 'Bitte ein Passwort festlegen.',
            'password.min' => 'Das Passwort muss mindestens 10 Zeichen lang sein.',
            'password.confirmed' => 'Die Passwort-Bestätigung stimmt nicht überein.',
        ]);

        $user = $existing ?? new User();
        $user->name = $data['name'];
        $user->email = $data['email'];
        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }
        if (! $user->exists) {
            // Der erste Benutzer ist Finanzwart (Freigaben) – eine getrennte Admin-Rolle gibt es nicht, alle Konten sind Admins.
            $user->is_finanzwart = true;
            $user->email_verified_at = now();
        }
        $user->save();
        $request->session()->put(SetupAccess::SESSION_ADMIN, $user->id);

        return null;
    }

    // ------------------------------------------------------------------
    // Zusatz-Endpunkte
    // ------------------------------------------------------------------

    /** Palette aus Primär-/Akzentfarbe ableiten (Live-Vorschau des Konfigurators). */
    public function derive(Request $request, ThemeService $themes): JsonResponse
    {
        $data = $request->validate([
            'primary' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'accent' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);

        $colors = $themes->fromBaseColors($data['primary'], $data['accent'] ?? null);

        return response()->json(['colors' => $colors, 'checks' => $themes->contrastChecks($colors)]);
    }

    /** Testmail mit den aktuellen (noch nicht gespeicherten) Formularwerten. */
    public function testMail(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'host' => ['required', 'string', 'max:255'],
            'port' => ['required', 'integer', 'between:1,65535'],
            'encryption' => ['nullable', 'in:tls,ssl,none'],
            'username' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:255'],
            'from_address' => ['required', 'email', 'max:255'],
            'from_name' => ['nullable', 'string', 'max:255'],
            'test_recipient' => ['required', 'email', 'max:255'],
        ], [
            'host.required' => 'Bitte den SMTP-Server angeben.',
            'port.required' => 'Bitte den Port angeben.',
            'from_address.required' => 'Bitte eine Absenderadresse angeben.',
            'test_recipient.required' => 'Bitte eine Empfängeradresse für die Testmail angeben.',
            'test_recipient.email' => 'Die Empfängeradresse ist ungültig.',
        ]);
        if ($validator->fails()) {
            return response()->json(['ok' => false, 'message' => $validator->errors()->first()], 422);
        }
        $data = $validator->validated();

        $password = $data['password'] ?? null;
        if (($password === null || $password === '') && MailSettings::hasPassword()) {
            $password = MailSettings::password();
        }

        $previous = ['default' => config('mail.default'), 'smtp' => config('mail.mailers.smtp'), 'from' => config('mail.from')];
        try {
            MailSettings::apply(['mailer' => 'smtp'] + $data, $password);
            Mail::raw(
                "Das ist eine Testmail aus dem Einrichtungsassistenten von Vereinswerk.\n\nWenn du diese Nachricht liest, funktioniert der E-Mail-Versand.",
                fn ($message) => $message->to($data['test_recipient'])->subject('Vereinswerk: Testmail')
            );

            return response()->json(['ok' => true, 'message' => 'Testmail an '.$data['test_recipient'].' wurde versendet. Bitte Posteingang (und Spam-Ordner) prüfen.']);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'message' => 'Versand fehlgeschlagen: '.mb_substr($e->getMessage(), 0, 300)], 422);
        } finally {
            config(['mail.default' => $previous['default'], 'mail.mailers.smtp' => $previous['smtp'], 'mail.from' => $previous['from']]);
            Mail::purge();
        }
    }

    /** Einrichtung abschließen: Flag setzen (dauerhafte Sperre), anmelden, optional Demo-Daten (nur lokal). */
    public function finish(Request $request)
    {
        $admin = $this->wizardAdmin($request);
        if (! $admin) {
            return redirect()->route('setup.step', 'admin');
        }

        if ($request->boolean('demo') && app()->environment('local')) {
            foreach (['MemberSeeder', 'PersonSeeder'] as $seeder) {
                app($seeder)->run();
            }
        }

        $this->setup->markCompleted();

        Auth::login($admin);
        $request->session()->regenerate();
        foreach (['setup.max', 'setup.draft', 'setup.preset', 'setup.mail_skipped', SetupAccess::SESSION_AUTH, SetupAccess::SESSION_ADMIN] as $key) {
            $request->session()->forget($key);
        }

        return view('setup.finished', [
            'club' => Branding::clubName(),
            'tokenConfigured' => $this->setup->tokenConfigured(),
        ]);
    }

    // ------------------------------------------------------------------
    // Hilfen
    // ------------------------------------------------------------------

    private function indexOf(string $step): int
    {
        $index = array_search($step, array_keys(self::STEPS), true);
        abort_if($index === false, 404);

        return $index;
    }

    private function wizardAdmin(Request $request): ?User
    {
        $id = $request->session()->get(SetupAccess::SESSION_ADMIN);

        return $id ? User::find($id) : null;
    }

    /** Eingaben beim Klick auf "Zurück" in der Session merken (ohne Passwörter und Dateien, ohne Validierung). */
    private function storeDraft(Request $request, string $step): void
    {
        $fields = match ($step) {
            'club' => array_merge(['club_name', 'club_short_name', 'club_tagline', 'club_bank', 'club_iban', 'club_bic', 'board'], SetupService::CLUB_TEXT_KEYS),
            'types' => ['preset'],
            'mail' => ['host', 'port', 'encryption', 'username', 'from_address', 'from_name', 'test_recipient'],
            'admin' => ['name', 'email'],
            default => [],
        };
        if ($fields === []) {
            return;
        }
        $draft = $request->only($fields);
        if (isset($draft['board'])) {
            $draft['board'] = array_values(array_filter(array_map(fn ($v) => is_string($v) ? mb_substr($v, 0, 120) : '', (array) $draft['board'])));
        }
        $request->session()->put('setup.draft.'.$step, $draft);
    }

    private function normalizeUrl(mixed $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }

        return preg_match('#^https?://#i', $url) ? $url : 'https://'.$url;
    }
}
