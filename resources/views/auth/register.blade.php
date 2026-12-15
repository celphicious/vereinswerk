@extends('layouts.app')

@section('title', 'Registrieren · '.config('app.name', 'Vereinswerk'))

@section('content')
<div class="mx-auto max-w-lg">
    <section class="vw-panel p-6 sm:p-8">
        <div class="mb-6">
            <h1 class="text-2xl font-semibold text-vw-ink">Registrieren</h1>
            <p class="mt-1 text-sm text-slate-500">
                Neues Admin-Konto anlegen
                <x-ui.tip text="Registrierung ist nur vorgesehen, wenn sie in der Umgebung freigeschaltet ist." />
            </p>
        </div>

        <form method="POST" action="{{ route('register') }}" class="space-y-1">
            @csrf

            <x-form.input
                label="Name"
                name="name"
                type="text"
                :value="old('name')"
                required
                autofocus
                autocomplete="name"
            />

            <x-form.input
                label="E-Mail-Adresse"
                name="email"
                type="email"
                :value="old('email')"
                required
                autocomplete="email"
            />

            <div class="mb-4">
                <label for="password" class="vw-label">Passwort</label>
                <input
                    id="password"
                    type="password"
                    name="password"
                    required
                    autocomplete="new-password"
                    class="vw-input @error('password') border-red-300 @enderror"
                >
                @error('password')
                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="mb-5">
                <label for="password-confirm" class="vw-label">Passwort bestätigen</label>
                <input
                    id="password-confirm"
                    type="password"
                    name="password_confirmation"
                    required
                    autocomplete="new-password"
                    class="vw-input"
                >
            </div>

            <button type="submit" class="vw-btn vw-btn-primary w-full">
                <i data-lucide="user-plus" class="h-4 w-4"></i>
                Registrieren
            </button>
        </form>

        <p class="mt-5 text-center text-sm text-slate-500">
            Bereits ein Konto?
            <a href="{{ route('login') }}" class="font-medium text-vw-deep hover:text-vw-ink">Anmelden</a>
        </p>
    </section>
</div>
@endsection
