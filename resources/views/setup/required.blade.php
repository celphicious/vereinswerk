@extends('layouts.setup')
@section('title', 'Noch nicht eingerichtet')
@section('content')
<section class="vw-panel mx-auto max-w-xl p-6 sm:p-8 text-center">
    <h1 class="text-2xl font-semibold text-vw-ink">Vereinswerk ist noch nicht eingerichtet</h1>
    <p class="mt-3 text-sm leading-relaxed text-slate-600">
        Bitte den Einrichtungslink aus dem Installer öffnen, um den Verein, das Erscheinungsbild und das erste
        Admin-Konto anzulegen. Der Link hat die Form <span class="font-mono">{{ rtrim(config('app.url'), '/') }}/setup?token=…</span>.
    </p>
    <p class="mt-3 text-xs text-slate-500">
        Den Link findest du am Ende der Installationsausgabe; das Token steht auch als <span class="font-mono">SETUP_TOKEN</span> in der <span class="font-mono">.env</span>.
    </p>
</section>
@endsection
