@extends('layouts.app')

@section('title', 'Antrag empfangen · '.config('app.name', 'Vereinswerk'))

@section('content')
<div class="mx-auto max-w-lg">
    <section class="vw-panel p-6 sm:p-8 text-center">
        <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-vw-mist text-vw-deep">
            <i data-lucide="mail-check" class="h-7 w-7"></i>
        </div>
        <h1 class="text-2xl font-semibold text-vw-ink">Mitgliedsantrag empfangen</h1>
        <p class="mt-3 text-sm leading-relaxed text-slate-600">
            Bitte prüfe deine E-Mails – du hast eine Bestätigung erhalten.
        </p>
    </section>
</div>
@endsection
