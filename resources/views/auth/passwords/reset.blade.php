@extends('layouts.app')

@section('title', 'Neues Passwort · '.config('app.name', 'Vereinswerk'))

@section('content')
<div class="mx-auto max-w-lg">
    <section class="vw-panel p-6 sm:p-8">
        <div class="mb-6">
            <h1 class="text-2xl font-semibold text-vw-ink">Neues Passwort setzen</h1>
            <p class="mt-1 text-sm text-slate-500">
                Bitte ein neues Passwort für dein Konto wählen.
            </p>
        </div>

        <form method="POST" action="{{ route('password.update') }}" class="space-y-1">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <x-form.input
                label="E-Mail-Adresse"
                name="email"
                type="email"
                :value="$email ?? old('email')"
                required
                autofocus
                autocomplete="email"
            />

            <div class="mb-4">
                <label for="password" class="vw-label">Neues Passwort</label>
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
                <i data-lucide="key-round" class="h-4 w-4"></i>
                Passwort speichern
            </button>
        </form>
    </section>
</div>
@endsection
