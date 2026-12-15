@extends('layouts.app')

@section('title', 'Passwort bestätigen · '.config('app.name', 'Vereinswerk'))

@section('content')
<div class="mx-auto max-w-lg">
    <section class="vw-panel p-6 sm:p-8">
        <div class="mb-6">
            <h1 class="text-2xl font-semibold text-vw-ink">Passwort bestätigen</h1>
            <p class="mt-1 text-sm text-slate-500">
                Bitte bestätige dein Passwort, bevor du fortfährst.
            </p>
        </div>

        <form method="POST" action="{{ route('password.confirm') }}" class="space-y-1">
            @csrf

            <div class="mb-5">
                <label for="password" class="vw-label">Passwort</label>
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

            <button type="submit" class="vw-btn vw-btn-primary w-full">
                <i data-lucide="shield-check" class="h-4 w-4"></i>
                Bestätigen
            </button>
        </form>

        @if (Route::has('password.request'))
            <p class="mt-5 text-center text-sm text-slate-500">
                <a href="{{ route('password.request') }}" class="font-medium text-vw-deep hover:text-vw-ink">
                    Passwort vergessen?
                </a>
            </p>
        @endif
    </section>
</div>
@endsection
