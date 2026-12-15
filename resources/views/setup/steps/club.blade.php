@extends('layouts.setup')
@section('title', 'Verein')
@section('content')
@php
    $v = fn ($key) => old($key, $values[$key] ?? '');
    $board = old('board', $values['board'] ?? []);
    $board = array_values((array) $board);
    if (count($board) === 0) { $board = ['']; }
@endphp
<form method="POST" action="{{ route('setup.save', 'club') }}" class="space-y-5" x-data="{ board: @js($board), add() { if (this.board.length < 5) this.board.push('') }, remove(i) { this.board.splice(i, 1); if (!this.board.length) this.board.push('') } }">
    @csrf
    <section class="vw-panel p-6">
        <h1 class="text-xl font-semibold text-vw-ink">Dein Verein</h1>
        <p class="mt-1 text-sm text-slate-500">Diese Angaben erscheinen auf Rechnungen, in E-Mails und im Impressum. Nur der Name ist Pflicht.</p>

        <div class="mt-4 grid gap-x-4 sm:grid-cols-2">
            <div class="sm:col-span-2"><x-form.input label="Vereinsname" name="club_name" :value="$v('club_name')" maxlength="120" required autofocus placeholder="z. B. Sportverein Musterstadt e.V." /></div>
            <x-form.input label="Kurzname" name="club_short_name" :value="$v('club_short_name')" maxlength="40" tip="Kurzform für enge Stellen, z. B. „SV Musterstadt“. Optional." />
            <x-form.input label="Untertitel" name="club_tagline" :value="$v('club_tagline')" maxlength="80" tip="Erscheint unter dem Namen in der Seitenleiste. Leer = „Mitglieder & Finanzen“." />
            <x-form.input label="Straße und Hausnummer" name="club_address" :value="$v('club_address')" maxlength="120" autocomplete="street-address" />
            <x-form.input label="PLZ und Ort" name="club_code" :value="$v('club_code')" maxlength="120" placeholder="12345 Musterstadt" />
            <x-form.input label="E-Mail" name="club_email" type="email" :value="$v('club_email')" maxlength="120" tip="Kontaktadresse des Vereins; dient auch als Antwortadresse für E-Mails." />
            <x-form.input label="Telefon" name="club_phone" type="tel" :value="$v('club_phone')" maxlength="40" />
            <div class="sm:col-span-2"><x-form.input label="Website" name="club_website" :value="$v('club_website')" maxlength="200" placeholder="https://www.example.org" /></div>
        </div>
    </section>

    <section class="vw-panel p-6">
        <h2 class="text-base font-semibold text-vw-ink">Register und Steuern</h2>
        <div class="mt-3 grid gap-x-4 sm:grid-cols-3">
            <div class="sm:col-span-3"><x-form.input label="Registergericht und -nummer" name="club_gericht" :value="$v('club_gericht')" maxlength="120" placeholder="Amtsgericht Musterstadt VR 12345" /></div>
            <x-form.input label="Steuernummer" name="club_steuernr" :value="$v('club_steuernr')" maxlength="40" />
            <x-form.input label="USt-IdNr." name="club_ustid" :value="$v('club_ustid')" maxlength="20" />
        </div>
    </section>

    <section class="vw-panel p-6">
        <h2 class="text-base font-semibold text-vw-ink">Vorstand</h2>
        <p class="mb-3 text-sm text-slate-500">Bis zu 5 Zeilen, z. B. „Erika Mustermann (Vorsitz)“. Sie erscheinen auf Rechnungen.</p>
        <template x-for="(row, i) in board" :key="i">
            <div class="mb-2 flex items-center gap-2">
                <input type="text" name="board[]" x-model="board[i]" maxlength="120" class="vw-input" :aria-label="`Vorstand Zeile ${i + 1}`" placeholder="Name (Funktion)">
                <button type="button" class="vw-btn vw-btn-ghost !px-3" @click="remove(i)" aria-label="Zeile entfernen">&times;</button>
            </div>
        </template>
        <button type="button" class="vw-btn vw-btn-ghost !py-2 !text-sm" x-show="board.length < 5" @click="add()">+ Zeile hinzufügen</button>
        @error('board.*')<p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
    </section>

    <section class="vw-panel p-6">
        <h2 class="text-base font-semibold text-vw-ink">Bankverbindung</h2>
        <p class="mb-3 text-sm text-slate-500">Für Rechnungen und Zahlungsabgleich. Die IBAN wird auf Gültigkeit geprüft.</p>
        <div class="grid gap-x-4 sm:grid-cols-2">
            <div class="sm:col-span-2"><x-form.input label="IBAN" name="club_iban" :value="$v('club_iban')" maxlength="40" placeholder="DE02 1203 0000 0000 2020 51" autocomplete="off" /></div>
            <x-form.input label="BIC" name="club_bic" :value="$v('club_bic')" maxlength="11" />
            <x-form.input label="Bank" name="club_bank" :value="$v('club_bank')" maxlength="80" />
        </div>
    </section>

    <div class="vw-panel p-5"><x-setup.nav /></div>
</form>
@endsection
