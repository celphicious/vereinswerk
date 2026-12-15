@extends('layouts.app')

@php $isNew = !$type->exists; @endphp

@section('heading', $isNew ? 'Neue Mitgliedsart' : 'Mitgliedsart bearbeiten')
@section('subheading', $isNew ? 'Art, Beitrag und Regeln festlegen' : $type->name)

@section('actions')
    <a href="{{ route('memberTypes') }}" class="vw-btn vw-btn-ghost !py-2 !text-sm">Zur Liste</a>
@endsection

@section('content')
<form class="vw-form" method="POST"
      action="{{ $isNew ? route('memberTypes.store') : route('memberTypes.update', $type->id) }}"
      x-data="{
          billable: @js((bool) old('billable', $isNew ? $type->billable : $type->billable)),
          converts: @js(old('converts_to_code', $type->converts_to_code) ?: ''),
          color: @js(old('color', $type->color ?: '#2563eb'))
      }">
    @csrf

    <x-form.section title="Bezeichnung" :collapsible="false">
        <div class="grid gap-x-4 md:grid-cols-2">
            <x-form.input name="name" label="Name" :value="$type->name" tip="Wird in Listen, Formularen und auf Rechnungen angezeigt." />
            @if($isNew)
                <x-form.input name="code" label="Code" :value="$type->code" maxlength="10" tip="Kurzes, eindeutiges Kürzel (max. 10 Zeichen, z. B. ORD). Wird beim Mitglied gespeichert und kann später nicht geändert werden." />
            @else
                <div class="mb-4">
                    <span class="vw-label">Code</span>
                    <div class="vw-input bg-slate-50"><code>{{ $type->code }}</code></div>
                </div>
            @endif
        </div>
        <div class="mb-4">
            <label class="vw-label" for="description">Beschreibung</label>
            <textarea id="description" name="description" rows="2" class="vw-input">{{ old('description', $type->description) }}</textarea>
            @error('description')<p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
        </div>
        <div class="grid gap-x-4 md:grid-cols-2">
            <div class="mb-4">
                <label class="vw-label" for="kind">Art der Mitglieder</label>
                @if($membersCount > 0)
                    <div class="vw-input bg-slate-50">{{ $type->isPerson() ? 'Person' : 'Organisation' }}</div>
                    <p class="mt-1 text-xs text-slate-500">Nicht änderbar, solange Mitglieder zugeordnet sind ({{ $membersCount }}).</p>
                @else
                    <select id="kind" name="kind" class="vw-input">
                        <option value="person" @selected(old('kind', $type->kind) === 'person')>Person (Anrede, Vorname, Nachname, Geburtsdatum …)</option>
                        <option value="organization" @selected(old('kind', $type->kind) === 'organization')>Organisation (Name, Registernummer, USt-IdNr., Kontakte …)</option>
                    </select>
                    @error('kind')<p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                @endif
            </div>
            <div class="mb-4">
                <label class="vw-label" for="color">Badge-Farbe</label>
                <div class="flex items-center gap-3">
                    <input id="color" name="color" type="color" class="h-10 w-16 cursor-pointer rounded border border-vw-line bg-white p-1" x-model="color">
                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold"
                          :style="`background-color: ${color}1f; color: ${color}; box-shadow: inset 0 0 0 1px ${color}55;`">Vorschau</span>
                </div>
                @error('color')<p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>
    </x-form.section>

    <x-form.section title="Beitrag" :collapsible="false">
        <label class="mb-4 flex items-start gap-2 text-sm text-slate-700">
            <input type="checkbox" name="billable" value="1" class="mt-1" x-model="billable">
            <span>Beitragspflichtig – für diese Mitgliedsart werden Beitragsrechnungen erstellt<br><span class="text-xs text-slate-500">Ohne Haken: beitragsfrei, keine Rechnung (z. B. Ehrenmitglieder, Kooperationspartner).</span></span>
        </label>
        <div x-show="billable" x-cloak>
            <div class="grid gap-x-4 md:grid-cols-2">
                <x-form.input name="annual_fee" type="number" step="0.01" min="0" label="Jahresbeitrag (€)" :value="number_format((float) $type->annual_fee, 2, '.', '')" />
            </div>
            <label class="mb-4 flex items-start gap-2 text-sm text-slate-700">
                <input type="checkbox" name="prorate_first_year" value="1" class="mt-1" @checked(old('prorate_first_year', $type->prorate_first_year) ? true : false)>
                <span>Im Eintrittsjahr anteilig berechnen (ab dem Monat nach dem Eintritt)<br><span class="text-xs text-slate-500">Ohne Haken wird im Eintrittsjahr immer der volle Jahresbeitrag berechnet (1.1.–31.12.).</span></span>
            </label>
        </div>
        <template x-if="!billable">
            <div>
                <input type="hidden" name="annual_fee" value="{{ number_format((float) $type->annual_fee, 2, '.', '') }}">
            </div>
        </template>
    </x-form.section>

    <x-form.section title="Automatischer Wechsel" description="Optional: nach einer Zeit wechselt das Mitglied automatisch in eine andere Mitgliedsart (z. B. Start-up → Ordentliches Mitglied)." tip="Der Wechsel wird zum 1.1. wirksam, der am oder nach Eintritt + Monaten liegt (0 Monate = zum Jahreswechsel nach dem Eintritt). Beiträge werden zum Stichtag 1.1. berechnet.">
        <div class="grid gap-x-4 md:grid-cols-2">
            <div class="mb-4">
                <label class="vw-label" for="converts_to_code">Wechsel zu</label>
                <select id="converts_to_code" name="converts_to_code" class="vw-input" x-model="converts">
                    <option value="">kein automatischer Wechsel</option>
                    @foreach($convertTargets as $target)
                        <option value="{{ $target->code }}" @selected(old('converts_to_code', $type->converts_to_code) === $target->code)>{{ $target->name }}</option>
                    @endforeach
                </select>
                @error('converts_to_code')<p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
            </div>
            <div x-show="converts" x-cloak>
                <x-form.input name="converts_after_months" type="number" min="0" max="1200" label="Nach Monaten Mitgliedschaft" :value="$type->converts_after_months" />
            </div>
        </div>
    </x-form.section>

    <x-form.section title="Verfügbarkeit" :collapsible="false">
        <label class="mb-3 flex items-start gap-2 text-sm text-slate-700">
            <input type="checkbox" name="public_signup" value="1" class="mt-1" @checked(old('public_signup', $type->public_signup) ? true : false)>
            <span>Im öffentlichen Beitrittsformular wählbar</span>
        </label>
        <label class="flex items-start gap-2 text-sm text-slate-700">
            <input type="hidden" name="active" value="0">
            <input type="checkbox" name="active" value="1" class="mt-1" @checked(old('active', $type->active) ? true : false)>
            <span>Aktiv (deaktivierte Arten sind in Formularen nicht mehr wählbar; bestehende Mitglieder bleiben unverändert)</span>
        </label>
    </x-form.section>

    <x-form.actions>
        <button type="submit" class="vw-btn vw-btn-primary">Speichern</button>
        <a class="vw-btn vw-btn-ghost" href="{{ route('memberTypes') }}">Abbrechen</a>
    </x-form.actions>
</form>
@endsection
