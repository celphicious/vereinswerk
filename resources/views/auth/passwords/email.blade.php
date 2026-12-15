@extends('layouts.app')

@section('title', 'Passwort zurücksetzen · '.config('app.name', 'Vereinswerk'))

@section('content')
<div class="mx-auto max-w-lg">
    <section class="vw-panel p-6 sm:p-8">
        <div class="mb-6">
            <h1 class="text-2xl font-semibold text-vw-ink">Passwort zurücksetzen</h1>
            <p class="mt-1 text-sm text-slate-500">
                Link zum Zurücksetzen per E-Mail anfordern
            </p>
        </div>

        @if (session('status'))
            <x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="space-y-1">
            @csrf

            <x-form.input
                label="E-Mail-Adresse"
                name="email"
                type="email"
                :value="old('email')"
                tip="Die E-Mail deines Admin-Kontos."
                required
                autofocus
                autocomplete="email"
            />

            <button type="submit" class="vw-btn vw-btn-primary w-full">
                <i data-lucide="mail" class="h-4 w-4"></i>
                Reset-Link senden
            </button>
        </form>

        <p class="mt-5 text-center text-sm text-slate-500">
            <a href="{{ route('login') }}" class="font-medium text-vw-deep hover:text-vw-ink">Zurück zum Login</a>
        </p>
    </section>
</div>
@endsection
