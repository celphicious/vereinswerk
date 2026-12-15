@extends('layouts.setup')
@section('title', 'E-Mail-Versand')
@section('content')
@php $v = fn ($key) => old($key, $values[$key] ?? ''); @endphp
<form method="POST" action="{{ route('setup.save', 'mail') }}" x-ref="form" class="vw-panel p-6 sm:p-8"
      x-data="{
        busy: false, result: null,
        async test() {
            this.busy = true; this.result = null;
            try {
                const res = await fetch(@js(route('setup.mail.test')), {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                    body: new FormData(this.$refs.form),
                });
                this.result = await res.json().catch(() => ({ ok: false, message: 'Unerwartete Antwort des Servers (HTTP ' + res.status + ').' }));
            } catch (e) {
                this.result = { ok: false, message: 'Der Server ist nicht erreichbar.' };
            } finally { this.busy = false; }
        }
      }">
    @csrf
    <h1 class="text-xl font-semibold text-vw-ink">E-Mail-Versand</h1>
    <p class="mt-1 text-sm text-slate-500">
        Für Rechnungen, Erinnerungen und Mitglieder-Mails braucht Vereinswerk einen SMTP-Zugang (z. B. von deinem E-Mail-Anbieter).
        Das Passwort wird verschlüsselt in der Datenbank gespeichert.
    </p>

    @if($storedMailer === 'smtp')
        <p class="mt-3 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800">Es sind bereits SMTP-Einstellungen gespeichert.</p>
    @endif

    <div class="mt-5 grid gap-x-4 sm:grid-cols-3">
        <div class="sm:col-span-2"><x-form.input label="SMTP-Server" name="host" :value="$v('host')" placeholder="smtp.example.org" autocomplete="off" /></div>
        <x-form.input label="Port" name="port" :value="$v('port')" inputmode="numeric" placeholder="587" />
        <div class="mb-4">
            <label for="encryption" class="vw-label">Verschlüsselung</label>
            <select name="encryption" id="encryption" class="vw-input">
                <option value="tls" @selected($v('encryption') === 'tls')>STARTTLS (Port 587)</option>
                <option value="ssl" @selected($v('encryption') === 'ssl')>SSL/TLS (Port 465)</option>
                <option value="none" @selected(in_array($v('encryption'), ['none', ''], true))>Keine</option>
            </select>
            @error('encryption')<p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
        </div>
        <x-form.input label="Benutzername" name="username" :value="$v('username')" autocomplete="off" />
        <div class="mb-4">
            <label for="password" class="vw-label">Passwort</label>
            <input type="password" name="password" id="password" class="vw-input" autocomplete="new-password" placeholder="{{ $hasPassword ? '•••••••• (gespeichert, leer lassen = unverändert)' : '' }}">
            @error('password')<p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
        </div>
        <x-form.input label="Absenderadresse" name="from_address" type="email" :value="$v('from_address')" placeholder="verein@example.org" />
        <x-form.input label="Absendername" name="from_name" :value="$v('from_name')" />
    </div>

    <div class="mt-2 rounded-xl border border-vw-line bg-vw-mist/50 p-4">
        <h2 class="text-sm font-semibold text-vw-ink">Testmail</h2>
        <p class="text-sm text-slate-500">Sendet mit den oben eingetragenen Werten eine Nachricht, ohne sie schon zu speichern.</p>
        <div class="mt-3 flex flex-wrap items-end gap-3">
            <div class="min-w-[14rem] flex-1">
                <label for="test_recipient" class="vw-label">Empfänger</label>
                <input type="email" name="test_recipient" id="test_recipient" class="vw-input" value="{{ $v('test_recipient') }}" placeholder="du@example.org">
            </div>
            <button type="button" class="vw-btn vw-btn-ghost" @click="test()" :disabled="busy">
                <span x-show="!busy">Testmail senden</span><span x-show="busy" x-cloak>Sende …</span>
            </button>
        </div>
        <p x-show="result" x-cloak class="mt-3 rounded-lg p-3 text-sm" :class="result && result.ok ? 'bg-emerald-50 text-emerald-800' : 'bg-red-50 text-red-700'" x-text="result && result.message" role="status"></p>
    </div>

    <p class="mt-4 text-sm text-slate-500">
        Du kannst diesen Schritt überspringen
        @if($effectiveMailer === 'log')
            – E-Mails werden dann nur ins Protokoll geschrieben (<span class="font-mono">log</span>-Mailer) und nicht versendet.
        @else
            – es bleibt beim aktuellen Mailer (<span class="font-mono">{{ $effectiveMailer }}</span>) aus der Server-Konfiguration.
        @endif
        Den Versand kannst du später unter „Systemeinstellungen“ einrichten.
    </p>

    <x-setup.nav skip="Überspringen" />
</form>
@endsection
