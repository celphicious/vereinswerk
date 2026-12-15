<!DOCTYPE html>
<html lang="de" {!! app(\App\Services\ThemeService::class)->htmlAttributes() !!}>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Selbstauskunft · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css'])
    <x-theme.head />
    <link rel="icon" type="{{ \App\Support\Branding::faviconMime() }}" href="{{ \App\Support\Branding::faviconUrl() }}">
    <style>
        .ss-btn {
            display: inline-block;
            background: var(--vw-deep);
            color: #fff !important;
            border: 0;
            border-radius: 8px;
            padding: 12px 18px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
        }
        .ss-btn:hover { background: var(--vw-ink); }
        .ss-btn-ghost {
            display: inline-block;
            background: #fff;
            color: var(--vw-deep) !important;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 10px 14px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
        }
        .ss-sticky {
            position: sticky;
            bottom: 0;
            margin: 24px -24px -24px;
            padding: 16px 24px;
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            border-radius: 0 0 16px 16px;
        }
        .ss-input {
            margin-top: 4px;
            width: 100%;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 8px 12px;
            box-sizing: border-box;
        }
        .ss-box {
            margin-top: 24px;
            padding-top: 24px;
            border-top: 1px solid #e2e8f0;
        }
        .ss-pre {
            white-space: pre-wrap;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px;
            font-size: 13px;
            line-height: 1.45;
        }
    </style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-800">
    <div class="mx-auto max-w-3xl px-4 py-10">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-[0.14em] text-slate-400">Selbstauskunft</p>
            <h1 class="mt-2 text-2xl font-semibold text-slate-900">{{ $member->display_name ?: ($person->vorname.' '.$person->nachname) }}</h1>
            <p class="mt-2 text-sm text-slate-600">
                Hier können Sie Ihre Stammdaten einsehen und Änderungen vorschlagen.
                Übernommene Änderungen erfolgen erst nach Prüfung durch die Verwaltung.
                @if(\App\Support\SepaIbanSettings::checksEnabled())
                    SEPA-Mandate werden nach E-Mail-Bestätigung sofort aktiv.
                @endif
            </p>

            @if(session('success'))
                <div class="mt-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
            @endif
            @if($errors->any())
                <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    <ul class="list-disc pl-5">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @if($pending)
                <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    Es liegt bereits ein Änderungsvorschlag zur Prüfung vor. Ein neuer Vorschlag ersetzt den alten.
                </div>
            @endif

            <form method="POST" action="{{ route('selfService.store', ['token' => $token]) }}" class="mt-6 space-y-4">
                @csrf
                <h2 class="text-sm font-semibold text-slate-900">Mitglied / Firma</h2>
                <div class="grid gap-3 sm:grid-cols-2">
                    @unless($member->isPerson())
                        <label class="text-sm">Firma<input name="firma" class="ss-input" value="{{ old('firma', $member->firma) }}"></label>
                    @endunless
                    <label class="text-sm">Webseite<input name="webseite" class="ss-input" value="{{ old('webseite', $member->webseite) }}"></label>
                    <label class="text-sm">Straße<input name="strasse" class="ss-input" value="{{ old('strasse', $member->strasse) }}"></label>
                    <label class="text-sm">PLZ<input name="plz" class="ss-input" value="{{ old('plz', $member->plz) }}"></label>
                    <label class="text-sm">Ort<input name="ort" class="ss-input" value="{{ old('ort', $member->ort) }}"></label>
                    <label class="text-sm">USt-ID<input name="ustidnr" class="ss-input" value="{{ old('ustidnr', $member->ustidnr) }}"></label>
                    <label class="text-sm">HR-Nr.<input name="hrnummer" class="ss-input" value="{{ old('hrnummer', $member->hrnummer) }}"></label>
                    <label class="text-sm">Bank<input name="bank" class="ss-input" value="{{ old('bank', $member->bank) }}"></label>
                    <label class="text-sm">IBAN<input name="iban" class="ss-input" value="{{ old('iban', $member->iban) }}"></label>
                    <label class="text-sm">BIC<input name="bic" class="ss-input" value="{{ old('bic', $member->bic) }}"></label>
                </div>

                <h2 class="pt-2 text-sm font-semibold text-slate-900">Mail-Kontakte</h2>
                <p class="text-sm text-slate-600">Hauptkontakt, Rechnungskontakt, Regulierer und Mailempfänger können hier angepasst werden.</p>

                @foreach(['f', 'b', 'c'] as $type)
                    @php $c = $contacts[$type] ?? null; @endphp
                    <div class="rounded-lg border border-slate-200 p-4">
                        <h3 class="mb-3 text-sm font-semibold text-slate-900">{{ $contactTypes[$type] }}</h3>
                        <input type="hidden" name="contacts[{{ $type }}][id]" value="{{ old('contacts.'.$type.'.id', optional($c)->id) }}">
                        <div class="grid gap-3 sm:grid-cols-2">
                            <label class="text-sm">Anrede
                                <select name="contacts[{{ $type }}][anrede]" class="ss-input">
                                    <option value="">—</option>
                                    <option value="Herr" @selected(old('contacts.'.$type.'.anrede', optional($c)->anrede) === 'Herr')>Herr</option>
                                    <option value="Frau" @selected(old('contacts.'.$type.'.anrede', optional($c)->anrede) === 'Frau')>Frau</option>
                                </select>
                            </label>
                            <label class="text-sm">Titel<input name="contacts[{{ $type }}][titel]" class="ss-input" value="{{ old('contacts.'.$type.'.titel', optional($c)->titel) }}"></label>
                            <label class="text-sm">Vorname<input name="contacts[{{ $type }}][vorname]" class="ss-input" value="{{ old('contacts.'.$type.'.vorname', optional($c)->vorname) }}"></label>
                            <label class="text-sm">Nachname<input name="contacts[{{ $type }}][nachname]" class="ss-input" value="{{ old('contacts.'.$type.'.nachname', optional($c)->nachname) }}"></label>
                            <label class="text-sm">E-Mail<input name="contacts[{{ $type }}][email]" type="email" class="ss-input" value="{{ old('contacts.'.$type.'.email', optional($c)->email) }}"></label>
                            <label class="text-sm">Telefon<input name="contacts[{{ $type }}][tel]" class="ss-input" value="{{ old('contacts.'.$type.'.tel', optional($c)->tel) }}"></label>
                            <label class="text-sm">Mobil<input name="contacts[{{ $type }}][mobil]" class="ss-input" value="{{ old('contacts.'.$type.'.mobil', optional($c)->mobil) }}"></label>
                            <label class="text-sm">Funktion<input name="contacts[{{ $type }}][funktion]" class="ss-input" value="{{ old('contacts.'.$type.'.funktion', optional($c)->funktion) }}"></label>
                            <label class="text-sm">Straße<input name="contacts[{{ $type }}][strasse]" class="ss-input" value="{{ old('contacts.'.$type.'.strasse', optional($c)->strasse) }}"></label>
                            <label class="text-sm">PLZ<input name="contacts[{{ $type }}][plz]" class="ss-input" value="{{ old('contacts.'.$type.'.plz', optional($c)->plz) }}"></label>
                            <label class="text-sm">Ort<input name="contacts[{{ $type }}][ort]" class="ss-input" value="{{ old('contacts.'.$type.'.ort', optional($c)->ort) }}"></label>
                        </div>
                    </div>
                @endforeach

                @foreach(($contacts['a'] ?? collect([null])) as $idx => $c)
                    <div class="rounded-lg border border-slate-200 p-4">
                        <h3 class="mb-3 text-sm font-semibold text-slate-900">{{ $contactTypes['a'] }} @if(count($contacts['a']) > 1)#{{ $idx + 1 }}@endif</h3>
                        <input type="hidden" name="contacts[a][{{ $idx }}][id]" value="{{ old('contacts.a.'.$idx.'.id', optional($c)->id) }}">
                        <div class="grid gap-3 sm:grid-cols-2">
                            <label class="text-sm">Anrede
                                <select name="contacts[a][{{ $idx }}][anrede]" class="ss-input">
                                    <option value="">—</option>
                                    <option value="Herr" @selected(old('contacts.a.'.$idx.'.anrede', optional($c)->anrede) === 'Herr')>Herr</option>
                                    <option value="Frau" @selected(old('contacts.a.'.$idx.'.anrede', optional($c)->anrede) === 'Frau')>Frau</option>
                                </select>
                            </label>
                            <label class="text-sm">Titel<input name="contacts[a][{{ $idx }}][titel]" class="ss-input" value="{{ old('contacts.a.'.$idx.'.titel', optional($c)->titel) }}"></label>
                            <label class="text-sm">Vorname<input name="contacts[a][{{ $idx }}][vorname]" class="ss-input" value="{{ old('contacts.a.'.$idx.'.vorname', optional($c)->vorname) }}"></label>
                            <label class="text-sm">Nachname<input name="contacts[a][{{ $idx }}][nachname]" class="ss-input" value="{{ old('contacts.a.'.$idx.'.nachname', optional($c)->nachname) }}"></label>
                            <label class="text-sm">E-Mail<input name="contacts[a][{{ $idx }}][email]" type="email" class="ss-input" value="{{ old('contacts.a.'.$idx.'.email', optional($c)->email) }}"></label>
                            <label class="text-sm">Telefon<input name="contacts[a][{{ $idx }}][tel]" class="ss-input" value="{{ old('contacts.a.'.$idx.'.tel', optional($c)->tel) }}"></label>
                            <label class="text-sm">Mobil<input name="contacts[a][{{ $idx }}][mobil]" class="ss-input" value="{{ old('contacts.a.'.$idx.'.mobil', optional($c)->mobil) }}"></label>
                            <label class="text-sm">Funktion<input name="contacts[a][{{ $idx }}][funktion]" class="ss-input" value="{{ old('contacts.a.'.$idx.'.funktion', optional($c)->funktion) }}"></label>
                            <label class="text-sm">Straße<input name="contacts[a][{{ $idx }}][strasse]" class="ss-input" value="{{ old('contacts.a.'.$idx.'.strasse', optional($c)->strasse) }}"></label>
                            <label class="text-sm">PLZ<input name="contacts[a][{{ $idx }}][plz]" class="ss-input" value="{{ old('contacts.a.'.$idx.'.plz', optional($c)->plz) }}"></label>
                            <label class="text-sm">Ort<input name="contacts[a][{{ $idx }}][ort]" class="ss-input" value="{{ old('contacts.a.'.$idx.'.ort', optional($c)->ort) }}"></label>
                        </div>
                    </div>
                @endforeach

                <label class="flex items-start gap-2 text-sm">
                    <input type="checkbox" name="newsletter_opt_out" value="1" class="mt-1" @checked(old('newsletter_opt_out', $member->newsletter_opt_out))>
                    <span>Von Newslettern abmelden (Beitrags- und Mahnmails bleiben möglich)</span>
                </label>

                <div class="ss-sticky">
                    <button type="submit" class="ss-btn">
                        Änderungen zur Prüfung einreichen
                    </button>
                    <p style="margin:8px 0 0;font-size:12px;color:#64748b;">
                        Stammdatenänderungen werden erst nach Admin-Freigabe übernommen.
                    </p>
                </div>
            </form>

            @if(\App\Support\SepaIbanSettings::checksEnabled())
            <div id="sepa" class="ss-box">
                <h2 class="text-sm font-semibold text-slate-900">SEPA-Lastschriftmandat</h2>
                <p class="mt-1 text-sm text-slate-600">
                    Erteilung und Widerruf mit Bestätigungscode per E-Mail an {{ $person->email ?: 'Ihren Kontakt' }}.
                    Nach erfolgreicher Bestätigung ist das Mandat sofort aktiv.
                </p>

                @if(empty($sepaCreditorId))
                    <div class="mt-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                        Die Gläubiger-ID ist noch nicht hinterlegt. Mandatserteilung ist vorübergehend nicht möglich.
                    </div>
                @endif

                @if($activeMandate)
                    <div class="mt-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-900">
                        Aktives Mandat: <strong>{{ $activeMandate->mandate_reference }}</strong>
                        · IBAN {{ $activeMandate->iban }}
                        · seit {{ optional($activeMandate->signed_on)->format('d.m.Y') }}
                    </div>

                    @if(session('sepa_step') === 'revoke_confirm' || $revokeOtpPending)
                        <form method="POST" action="{{ route('selfService.sepa.revokeConfirm', ['token' => $token]) }}" class="mt-4 space-y-3">
                            @csrf
                            <p class="text-sm text-slate-700">Bitte geben Sie den 6-stelligen Code aus der E-Mail ein, um das Mandat zu widerrufen.</p>
                            <label class="text-sm">Bestätigungscode
                                <input name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required class="ss-input" autocomplete="one-time-code">
                            </label>
                            <button type="submit" class="ss-btn">Widerruf bestätigen</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('selfService.sepa.revokeOtp', ['token' => $token]) }}" class="mt-4 space-y-3">
                            @csrf
                            <label class="flex items-start gap-2 text-sm">
                                <input type="checkbox" name="sepa_revoke_accept" value="1" class="mt-1" required>
                                <span>Ich widerrufe das SEPA-Lastschriftmandat {{ $activeMandate->mandate_reference }}.</span>
                            </label>
                            <button type="submit" class="ss-btn-ghost">Code zum Widerruf anfordern</button>
                        </form>
                    @endif
                @elseif(session('sepa_step') === 'issue_confirm' || $issueOtpPending)
                    <form method="POST" action="{{ route('selfService.sepa.issueConfirm', ['token' => $token]) }}" class="mt-4 space-y-3">
                        @csrf
                        <p class="text-sm text-slate-700">Bitte geben Sie den 6-stelligen Code aus der E-Mail ein, um das Mandat zu erteilen.</p>
                        <label class="text-sm">Bestätigungscode
                            <input name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required class="ss-input" autocomplete="one-time-code">
                        </label>
                        <button type="submit" class="ss-btn">Mandat mit Code aktivieren</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('selfService.sepa.issueOtp', ['token' => $token]) }}" class="mt-4 space-y-3">
                        @csrf
                        <div class="grid gap-3 sm:grid-cols-2">
                            <label class="text-sm sm:col-span-2">Kontoinhaber
                                <input name="sepa_account_holder" required class="ss-input" value="{{ old('sepa_account_holder', $member->display_name) }}">
                            </label>
                            <label class="text-sm">IBAN
                                <input name="sepa_iban" required class="ss-input" value="{{ old('sepa_iban', $member->iban) }}">
                            </label>
                            <label class="text-sm">BIC
                                <input name="sepa_bic" class="ss-input" value="{{ old('sepa_bic', $member->bic) }}">
                            </label>
                            <label class="text-sm sm:col-span-2">Vollständiger Name zur Bestätigung (tippen)
                                <input name="sepa_signed_name" required class="ss-input" value="{{ old('sepa_signed_name', trim($person->vorname.' '.$person->nachname)) }}" placeholder="Vor- und Nachname">
                            </label>
                        </div>

                        <div class="ss-pre">{{ $sepaMandatePreview }}</div>

                        <label class="flex items-start gap-2 text-sm">
                            <input type="checkbox" name="sepa_accept" value="1" class="mt-1" required>
                            <span>Ich habe den Mandatstext gelesen und erteile das SEPA-Lastschriftmandat an {{ $sepaCreditorName }} (Gläubiger-ID: {{ $sepaCreditorId ?: '–' }}).</span>
                        </label>

                        <button type="submit" class="ss-btn" @disabled(empty($sepaCreditorId))>
                            Bestätigungscode anfordern
                        </button>
                    </form>
                @endif
            </div>
            @endif

            @if($publicDocs->isNotEmpty())
                <div class="ss-box">
                    <h2 class="text-sm font-semibold text-slate-900">Dokumente</h2>
                    <ul class="mt-3 space-y-2 text-sm">
                        @foreach($publicDocs as $doc)
                            <li>
                                <a class="text-vw-deep hover:underline" href="{{ route('selfService.document', ['token' => $token, 'id' => $doc->id]) }}">
                                    {{ \App\ClubDocument::categoryLabel($doc->category) }}: {{ $doc->title }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>
</body>
</html>
