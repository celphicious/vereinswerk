@extends('layouts.setup')
@section('title', 'Willkommen')
@section('content')
<form method="POST" action="{{ route('setup.save', 'welcome') }}" class="vw-panel p-6 sm:p-8">
    @csrf
    <h1 class="text-2xl font-semibold text-vw-ink">Willkommen bei Vereinswerk</h1>
    <p class="mt-2 max-w-2xl text-sm leading-relaxed text-slate-600">
        In wenigen Schritten richtest du deinen Verein ein: Vereinsdaten, Erscheinungsbild, Mitgliedsarten,
        E-Mail-Versand und dein Admin-Konto. Alles lässt sich später in der Anwendung ändern.
    </p>

    <h2 class="mt-6 text-base font-semibold text-vw-ink">Systemcheck</h2>
    <ul class="mt-3 divide-y divide-vw-line rounded-xl border border-vw-line">
        @foreach($checks as $check)
            <li class="flex items-start gap-3 p-3">
                <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-sm font-bold
                    {{ $check['ok'] ? 'bg-emerald-100 text-emerald-700' : ($check['blocking'] ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700') }}"
                    aria-label="{{ $check['ok'] ? 'in Ordnung' : ($check['blocking'] ? 'Fehler' : 'Hinweis') }}">
                    {{ $check['ok'] ? '✓' : ($check['blocking'] ? '✕' : '!') }}
                </span>
                <div class="min-w-0">
                    <p class="!m-0 text-sm font-semibold text-vw-ink">{{ $check['label'] }}</p>
                    <p class="!m-0 mt-0.5 text-sm text-slate-600">{{ $check['hint'] }}</p>
                </div>
            </li>
        @endforeach
    </ul>

    @unless($ok)
        <p class="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-700">
            Die Einrichtung kann erst fortgesetzt werden, wenn die rot markierten Punkte behoben sind. Danach diese Seite neu laden.
        </p>
    @endunless

    <x-setup.nav :back="false" next="Einrichtung starten" :next-disabled="! $ok" />
</form>
@endsection
