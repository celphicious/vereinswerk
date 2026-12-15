@extends('layouts.setup')
@section('title', 'Fertig')
@section('content')
<form method="POST" action="{{ route('setup.finish') }}" class="vw-panel p-6 sm:p-8">
    @csrf
    <h1 class="text-xl font-semibold text-vw-ink">Alles bereit</h1>
    <p class="mt-1 text-sm text-slate-500">Prüfe die Zusammenfassung. Mit „Einrichtung abschließen“ wird der Assistent dauerhaft gesperrt und du wirst angemeldet.</p>

    <dl class="mt-5 divide-y divide-vw-line rounded-xl border border-vw-line text-sm">
        <div class="grid gap-1 p-3 sm:grid-cols-[11rem_1fr]"><dt class="font-semibold text-vw-ink">Verein</dt><dd class="text-slate-700">{{ $club }}</dd></div>
        <div class="grid gap-1 p-3 sm:grid-cols-[11rem_1fr]"><dt class="font-semibold text-vw-ink">Mitgliedsarten</dt>
            <dd class="text-slate-700">{{ $types->map(fn ($t) => $t->name)->implode(', ') ?: '—' }}</dd></div>
        <div class="grid gap-1 p-3 sm:grid-cols-[11rem_1fr]"><dt class="font-semibold text-vw-ink">E-Mail-Versand</dt>
            <dd class="text-slate-700">
                @if($mail && $mail['mailer'] === 'smtp')
                    SMTP über {{ $mail['host'] }}:{{ $mail['port'] }}, Absender {{ $mail['from_address'] }}
                @elseif($effectiveMailer === 'log')
                    nicht eingerichtet – E-Mails werden nur ins Protokoll geschrieben
                @else
                    Server-Konfiguration ({{ $effectiveMailer }})
                @endif
            </dd></div>
        <div class="grid gap-1 p-3 sm:grid-cols-[11rem_1fr]"><dt class="font-semibold text-vw-ink">Admin-Konto</dt><dd class="text-slate-700">{{ $admin->name }} ({{ $admin->email }})</dd></div>
    </dl>

    @if($local)
        <label class="mt-5 flex items-start gap-2 text-sm text-slate-700">
            <input type="checkbox" name="demo" value="1" class="mt-0.5 rounded border-vw-line text-vw-deep">
            <span>Demo-Daten (Musterverein mit Beispielmitgliedern) einspielen <span class="text-slate-500">– nur in der lokalen Entwicklung, benötigt die Vorlage „Allgemeiner Verein“</span></span>
        </label>
    @endif

    <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-vw-line pt-5">
        <a href="{{ route('setup.step', 'admin') }}" class="vw-btn vw-btn-ghost">&larr; Zurück</a>
        <button type="submit" class="vw-btn vw-btn-primary">Einrichtung abschließen</button>
    </div>
</form>
@endsection
