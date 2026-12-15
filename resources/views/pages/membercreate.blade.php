@extends('layouts.app')

@section('heading', $auth ? 'Mitglied anlegen' : 'Mitglied werden')
@section('subheading', $auth ? 'Neues Mitglied, Debitor oder Kreditor erfassen' : 'Mitgliedsantrag stellen')

@php
    $typeMeta = $types->mapWithKeys(fn ($t) => [$t->code => [
        'name' => $t->name,
        'kind' => $t->kind,
        'system' => (bool) $t->is_system,
    ]])->all();
    $initialCode = old('mitgliedsstatus', $selectedCode);
@endphp

@section('content')
<form
    class="form-horizontal vw-form"
    id="myForm"
    method="POST"
    action="{{ action([\App\Http\Controllers\MemberController::class, 'doCreate']) }}"
    x-data="{
        code: @js($initialCode),
        types: @js($typeMeta),
        kind: @js(old('kind', 'organization')),
        extraBill: @js(old('extraBillSet', '0') === '1'),
        get t() { return this.types[this.code] || {}; },
        get isSystem() { return !!this.t.system; },
        get isPerson() { return this.isSystem ? this.kind === 'person' : this.t.kind === 'person'; },
        get isKreditor() { return this.code === '{{ \App\MemberType::KREDITOR }}'; },
        get numberLabel() {
            if (this.code === '{{ \App\MemberType::DEBITOR }}') return 'Debitornummer';
            if (this.isKreditor) return 'Kreditornummer';
            return 'Mitgliedsnummer';
        }
    }"
>
    @csrf
    <fieldset class="contents">

        <x-form.section title="Mitgliedsart" description="Art der Mitgliedschaft wählen – die passenden Felder erscheinen darunter." :collapsible="false">
            @if($types->isEmpty())
                <p class="text-sm text-slate-600">Es sind noch keine Mitgliedsarten für die Anmeldung freigegeben.</p>
            @endif
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($types as $type)
                    <label class="flex cursor-pointer gap-3 rounded-xl border border-vw-line bg-white p-3 text-sm transition hover:border-vw-deep"
                           :class="code === '{{ $type->code }}' ? 'ring-2 ring-vw-deep' : ''">
                        <input type="radio" name="mitgliedsstatus" value="{{ $type->code }}" class="mt-1" x-model="code" @checked($initialCode === $type->code)>
                        <span class="min-w-0">
                            <span class="flex flex-wrap items-center gap-2">
                                <x-ui.type-badge :type="$type" />
                                <span class="text-xs text-slate-500">{{ $type->is_system ? 'Buchhaltung' : ($type->isPerson() ? 'Person' : 'Organisation') }}</span>
                            </span>
                            @if($type->description)
                                <span class="mt-1 block text-xs text-slate-500">{{ $type->description }}</span>
                            @endif
                            @if(!$type->is_system)
                                <span class="mt-1 block text-xs font-medium text-slate-700">
                                    @if($type->billable && (float) $type->annual_fee > 0)
                                        {{ number_format((float) $type->annual_fee, 2, ',', '.') }} € pro Jahr
                                    @else
                                        beitragsfrei
                                    @endif
                                </span>
                            @endif
                        </span>
                    </label>
                @endforeach
            </div>
            @error('mitgliedsstatus')<p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>@enderror

            <div class="mt-4" x-show="isSystem" x-cloak>
                <span class="vw-label">Art des Kontakts</span>
                <label class="mr-4 inline-flex items-center gap-2 text-sm"><input type="radio" name="kind" value="organization" x-model="kind"> Organisation / Firma</label>
                <label class="inline-flex items-center gap-2 text-sm"><input type="radio" name="kind" value="person" x-model="kind"> Privatperson</label>
            </div>
        </x-form.section>

        <x-form.section title="Stammdaten" description="Name, Adresse und Registerdaten." tip="Der Kurzname erscheint auf Rechnungen und in Listen." :collapsible="false">
            <div class="grid gap-x-4 md:grid-cols-2">
                @if($auth)
                    <div class="mb-4">
                        <label for="mitgliedsnummer" class="vw-label" x-text="numberLabel">Mitgliedsnummer</label>
                        <input id="mitgliedsnummer" name="mitgliedsnummer" type="text" class="vw-input{{ $errors->has('mitgliedsnummer') ? ' border-red-300' : '' }}" value="{{ old('mitgliedsnummer', $nextNumber) }}">
                        @error('mitgliedsnummer')<p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                    </div>
                @endif

                <div x-show="!isPerson" x-cloak class="contents">
                    <x-form.input name="firma" label="Name der Organisation" />
                    <x-form.input name="kurzname" label="Kurzname" tip="Erscheint auf Rechnungen und in Listen." />
                </div>

                <x-form.input name="strasse" label="Straße / Hausnr." />
                <div class="grid grid-cols-3 gap-x-4">
                    <div class="col-span-1"><x-form.input name="plz" label="PLZ" /></div>
                    <div class="col-span-2"><x-form.input name="ort" label="Ort" /></div>
                </div>

                <div x-show="!isPerson" x-cloak class="contents">
                    <x-form.input name="webseite" label="Webseite" placeholder="optional" />
                    <x-form.input name="hrnummer" label="Registernummer" placeholder="optional (z. B. Vereinsregister)" />
                    <x-form.input name="ustidnr" label="USt-IdNr." placeholder="optional" />
                </div>
            </div>
        </x-form.section>

        <x-form.section title="Bankverbindung" description="Für Lastschrift und Zahlungsabgleich{{ $sepaChecks ? ' (Pflichtangabe)' : ' (optional)' }}.">
            <div class="grid gap-x-4 md:grid-cols-3">
                <x-form.input name="bank" label="Bank" />
                <x-form.input name="iban" label="IBAN" />
                <x-form.input name="bic" label="BIC" />
            </div>
        </x-form.section>

        <x-form.section :title="'Kontakt'" description="Hauptkontakt der Organisation bzw. persönliche Daten." :collapsible="false">
            <h3 class="mb-3 text-sm font-semibold text-vw-ink" x-text="isPerson ? 'Persönliche Daten' : (isKreditor ? 'Ansprechpartner (optional)' : 'Hauptkontakt')"></h3>
            @include('pages.memberform.contact', [
                'prefix' => 'mc',
                'showBirth' => true,
                'withAddress' => false,
                'functionLabel' => 'Funktion bzw. Beruf',
            ])
        </x-form.section>

        <div x-show="!isKreditor" x-cloak>
            <x-form.section title="Rechnungskontakt" description="Optional: abweichender Empfänger für Rechnungen und Mahnungen.">
                <label class="mb-4 flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" x-model="extraBill">
                    Gesonderten Rechnungsempfänger angeben (sonst geht die Rechnung an den Hauptkontakt)
                </label>
                <input type="hidden" name="extraBillSet" :value="extraBill ? '1' : '0'">
                <div x-show="extraBill" x-cloak>
                    @include('pages.memberform.contact', [
                        'prefix' => 'bc',
                        'showBirth' => false,
                        'withAddress' => true,
                        'functionLabel' => 'Funktion',
                    ])
                    <div class="grid gap-x-4 md:grid-cols-2">
                        <x-form.input name="bcextFirma" label="Externe Rechnungsfirma" placeholder="optional" />
                        <x-form.input name="bckostenstelle" label="Kostenstelle" placeholder="optional" />
                        <div class="mb-4">
                            <label class="vw-label" for="bckennungstyp">Kennungstyp</label>
                            <select id="bckennungstyp" name="bckennungstyp" class="vw-input">
                                <option value="referenz" @selected(old('bckennungstyp') === 'referenz')>Referenz</option>
                                <option value="banf" @selected(old('bckennungstyp') === 'banf')>Bestellnummer (BANF)</option>
                            </select>
                        </div>
                        <x-form.input name="bcrechnungskennung" label="Rechnungskennung" placeholder="optional" />
                    </div>
                </div>
            </x-form.section>
        </div>

        <div x-show="!isPerson" x-cloak>
            <x-form.section title="Weitere Mailempfänger" description="Optional: weitere Personen der Organisation, die Vereinsmails erhalten sollen. Jede Person bekommt eine eigene Mail (kein CC).">
                <div class="vw-table-wrap overflow-x-auto">
                    <table class="table w-full">
                        <thead>
                            <tr><th>Anrede</th><th>Vorname</th><th>Nachname</th><th>E-Mail</th></tr>
                        </thead>
                        <tbody>
                            @for($i = 1; $i <= 5; $i++)
                                <tr>
                                    <td>
                                        <select name="mail{{ $i }}anrede" class="vw-input">
                                            <option value="Herr" @selected(old("mail{$i}anrede") !== 'Frau')>Herr</option>
                                            <option value="Frau" @selected(old("mail{$i}anrede") === 'Frau')>Frau</option>
                                        </select>
                                    </td>
                                    <td><input name="mail{{ $i }}vorname" type="text" class="vw-input" value="{{ old("mail{$i}vorname") }}"></td>
                                    <td><input name="mail{{ $i }}nachname" type="text" class="vw-input" value="{{ old("mail{$i}nachname") }}"></td>
                                    <td><input name="mail{{ $i }}mail" type="email" class="vw-input" value="{{ old("mail{$i}mail") }}"></td>
                                </tr>
                            @endfor
                        </tbody>
                    </table>
                </div>
                <p class="mt-2 text-xs text-slate-500">Nur Zeilen mit E-Mail-Adresse werden übernommen.</p>
            </x-form.section>
        </div>

        @if($auth == 0)
            <x-form.section title="Sicherheitscheck" description="Bitte die Rechenaufgabe lösen." :collapsible="false">
                <div class="form-group">
                    <p class="mb-3 text-sm text-slate-600">Bestätigung, dass Sie kein Computer sind:</p>
                    <div class="captcha mb-3 flex flex-wrap items-center gap-3">
                        <span>{!! captcha_img() !!}</span>
                        <button type="button" class="vw-btn vw-btn-ghost !py-2 !text-sm" id="reloadCaptcha" title="Captcha neu laden"
                                @click="fetch('{{ url('reload-captcha') }}').then(r => r.json()).then(d => $root.querySelector('.captcha span').innerHTML = d.captcha)">
                            &#x21bb; Neu laden
                        </button>
                    </div>
                    <input id="captcha" type="text" class="form-control vw-input max-w-xs" placeholder="Lösungszahl eingeben" name="captcha" required="required">
                </div>
            </x-form.section>
        @endif

        <x-form.actions>
            <button style="cursor:pointer" type="submit" id="submitRequest" name="submitRequest" class="vw-btn vw-btn-primary">
                {{ $auth ? 'Mitglied anlegen' : 'Mitgliedschaft beantragen' }}
            </button>
            @if($auth)
                <a class="vw-btn vw-btn-ghost" href="{{ route('members') }}">Abbrechen</a>
            @endif
        </x-form.actions>
    </fieldset>
</form>
@endsection
