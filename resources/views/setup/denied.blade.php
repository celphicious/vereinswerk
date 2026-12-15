@extends('layouts.setup')
@section('title', 'Zugriff nicht möglich')
@section('content')
<section class="vw-panel mx-auto max-w-xl p-6 sm:p-8">
    <h1 class="text-2xl font-semibold text-vw-ink">Einrichtung nicht freigegeben</h1>
    <p class="mt-3 text-sm leading-relaxed text-slate-600">
        Der Einrichtungsassistent ist nur über den persönlichen Einrichtungslink erreichbar
        (<span class="font-mono">…/setup?token=…</span>). Den Link zeigt der Installer am Ende der Installation an;
        das Token steht außerdem als <span class="font-mono">SETUP_TOKEN</span> in der <span class="font-mono">.env</span> auf dem Server.
    </p>
</section>
@endsection
