@extends('layouts.setup')
@section('title', 'Fertig')
@section('content')
<section class="vw-panel mx-auto max-w-2xl p-6 text-center sm:p-8">
    <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-2xl text-emerald-700">&#10003;</div>
    <h1 class="text-2xl font-semibold text-vw-ink">{{ $club }} ist eingerichtet</h1>
    <p class="mt-2 text-sm text-slate-600">Du bist angemeldet. Der Einrichtungsassistent ist ab sofort dauerhaft gesperrt.</p>
    <a href="{{ url('/home') }}" class="vw-btn vw-btn-primary mt-6">Zum Dashboard</a>

    <div class="mt-6 rounded-xl bg-vw-mist/60 p-4 text-left text-sm text-slate-600">
        <p class="font-semibold text-vw-ink">Gut zu wissen</p>
        <ul class="mt-2 list-disc space-y-1 pl-5">
            <li>Vereinsdaten, Farben, Mitgliedsarten und E-Mail-Versand findest du später in den Einstellungen und unter „Mitgliedsarten“.</li>
            @if($tokenConfigured)
                <li>Die Zeile <span class="font-mono">SETUP_TOKEN</span> in der <span class="font-mono">.env</span> kannst du entfernen – nötig ist das nicht, weil der Assistent in der Datenbank gesperrt ist.</li>
            @endif
        </ul>
    </div>
</section>
@endsection
