@extends('layouts.app')

@section('title', 'Login · '.config('app.name', 'Vereinswerk'))

@section('content')
@php
    $clubName = \App\Support\Branding::clubName();
    $clubAddress = \App\Setting::value('club_address');
    $clubCode = \App\Setting::value('club_code');
    $clubEmail = \App\Setting::value('club_email');
@endphp
<div class="mx-auto grid max-w-5xl items-center gap-8 lg:grid-cols-[1.1fr_0.9fr]">
    <section class="hidden lg:block">
        <p class="mb-3 text-sm font-semibold uppercase tracking-[0.16em] text-vw-deep">{{ $clubName }}</p>
        <h2 class="max-w-md text-4xl font-semibold leading-tight text-vw-ink">
            Mitglieder, Rechnungen und Kommunikation – klar und ruhig im Griff.
        </h2>
        <p class="mt-4 max-w-md text-base leading-relaxed text-slate-600">
            Melde dich an, um Stammdaten zu pflegen, Beitragsrechnungen zu steuern und den Versand vorzubereiten.
        </p>
    </section>

    <section class="vw-panel p-6 sm:p-8">
        <div class="mb-6">
            <h1 class="text-2xl font-semibold text-vw-ink">Anmelden</h1>
            <p class="mt-1 text-sm text-slate-500">
                Zugang für die Vereinsverwaltung
                <x-ui.tip text="Nur freigeschaltete Admin-Konten können sich hier anmelden." />
            </p>
        </div>

        <form method="POST" action="{{ route('login') }}" class="space-y-1">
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

            <div class="mb-4">
                <label for="password" class="vw-label inline-flex items-center gap-2">
                    <span>Passwort</span>
                    <x-ui.tip text="Bei Problemen nutze „Passwort vergessen“ oder wende dich an die Administration." />
                </label>
                <input
                    id="password"
                    type="password"
                    name="password"
                    required
                    autocomplete="current-password"
                    class="vw-input @error('password') border-red-300 @enderror"
                >
                @error('password')
                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="mb-5 flex items-center justify-between gap-3">
                <label class="inline-flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }} class="rounded border-vw-line text-vw-deep focus:ring-vw-bright">
                    Angemeldet bleiben
                </label>

                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="text-sm font-medium text-vw-deep hover:text-vw-ink">
                        Passwort vergessen?
                    </a>
                @endif
            </div>

            <button type="submit" class="vw-btn vw-btn-primary w-full">
                <i data-lucide="log-in" class="h-4 w-4"></i>
                Einloggen
            </button>
        </form>
    </section>
</div>

<section class="mx-auto mt-10 max-w-5xl vw-panel p-5 sm:p-6">
    <h2 class="text-base font-semibold text-vw-ink">Impressum</h2>
    <p class="mt-2 text-sm leading-relaxed text-slate-600">
        {{ $clubName }}
        @if($clubAddress)<br>{{ $clubAddress }}@endif
        @if($clubCode)<br>{{ $clubCode }}@endif
    </p>
    @if($clubEmail)
        <p class="mt-2 text-sm text-slate-600">
            E-Mail: <a href="mailto:{{ $clubEmail }}" class="text-vw-deep hover:text-vw-ink">{{ $clubEmail }}</a>
        </p>
    @endif
</section>
@endsection
