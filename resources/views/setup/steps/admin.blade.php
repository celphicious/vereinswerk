@extends('layouts.setup')
@section('title', 'Admin-Konto')
@section('content')
@php $v = fn ($key) => old($key, $values[$key] ?? ''); @endphp
<form method="POST" action="{{ route('setup.save', 'admin') }}" class="vw-panel p-6 sm:p-8"
      x-data="{
        pw: '',
        get score() {
            const p = this.pw; if (!p) return 0;
            let s = 0;
            if (p.length >= 10) s++;
            if (p.length >= 14) s++;
            if (/[a-z]/.test(p) && /[A-Z]/.test(p)) s++;
            if (/\d/.test(p)) s++;
            if (/[^A-Za-z0-9]/.test(p)) s++;
            return Math.min(s, 4);
        },
        get label() { return ['', 'Schwach', 'Ausreichend', 'Gut', 'Stark'][this.score] || 'Zu kurz'; },
        get color() { return this.pw.length < 10 ? 'bg-red-500' : ['bg-red-500', 'bg-red-500', 'bg-amber-500', 'bg-lime-500', 'bg-emerald-500'][this.score]; }
      }">
    @csrf
    <h1 class="text-xl font-semibold text-vw-ink">Dein Admin-Konto</h1>
    <p class="mt-1 text-sm text-slate-500">
        Mit diesem Konto meldest du dich an und kannst weitere Admins anlegen. Das Konto erhält alle Rechte
        (inklusive Freigaben als Finanzwart).
    </p>
    @if($adminExists)
        <p class="mt-3 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800">Das Konto wurde bereits angelegt. Das Passwort kannst du leer lassen, um es beizubehalten.</p>
    @endif

    <div class="mt-5 grid gap-x-4 sm:grid-cols-2">
        <x-form.input label="Name" name="name" :value="$v('name')" required autocomplete="name" />
        <x-form.input label="E-Mail-Adresse (Login)" name="email" type="email" :value="$v('email')" required autocomplete="username" />
        <div class="mb-4">
            <label for="password" class="vw-label">Passwort</label>
            <input type="password" name="password" id="password" x-model="pw" minlength="10" @if(! $adminExists) required @endif autocomplete="new-password" class="vw-input @error('password') border-red-300 @enderror">
            @error('password')<p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
            <div class="mt-2" x-show="pw.length" x-cloak>
                <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-200"><div class="h-full rounded-full transition-all" :class="color" :style="`width: ${Math.max(score, 1) * 25}%`"></div></div>
                <p class="mt-1 text-xs text-slate-500">Stärke: <span class="font-semibold" x-text="pw.length < 10 ? 'Zu kurz (mindestens 10 Zeichen)' : label"></span></p>
            </div>
        </div>
        <div class="mb-4">
            <label for="password_confirmation" class="vw-label">Passwort wiederholen</label>
            <input type="password" name="password_confirmation" id="password_confirmation" @if(! $adminExists) required @endif autocomplete="new-password" class="vw-input">
        </div>
    </div>
    <p class="text-xs text-slate-500">Mindestens 10 Zeichen. Ein Satz aus mehreren Wörtern ist sicherer und leichter zu merken als ein kurzes Passwort mit Sonderzeichen.</p>

    <x-setup.nav />
</form>
@endsection
