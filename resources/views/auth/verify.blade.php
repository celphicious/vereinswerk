@extends('layouts.app')

@section('title', 'E-Mail bestätigen · '.config('app.name', 'Vereinswerk'))

@section('content')
<div class="mx-auto max-w-lg">
    <section class="vw-panel p-6 sm:p-8">
        <div class="mb-6">
            <h1 class="text-2xl font-semibold text-vw-ink">E-Mail bestätigen</h1>
            <p class="mt-1 text-sm text-slate-500">
                Bitte prüfe dein Postfach auf den Bestätigungslink.
            </p>
        </div>

        @if (session('resent'))
            <x-ui.alert type="success" class="mb-4">
                Ein neuer Bestätigungslink wurde an deine E-Mail-Adresse gesendet.
            </x-ui.alert>
        @endif

        <div class="space-y-3 text-sm leading-relaxed text-slate-600">
            <p>Bevor du fortfährst, öffne bitte den Link in der Bestätigungsmail.</p>
            <p>
                Keine E-Mail erhalten?
                <form class="inline" method="POST" action="{{ route('verification.resend') }}">
                    @csrf
                    <button type="submit" class="font-medium text-vw-deep hover:text-vw-ink underline">
                        Erneut anfordern
                    </button>
                </form>
            </p>
        </div>
    </section>
</div>
@endsection
