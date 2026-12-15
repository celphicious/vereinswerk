<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" {!! app(\App\Services\ThemeService::class)->htmlAttributes() !!}>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Einrichtung') · Vereinswerk</title>
    <link rel="icon" type="{{ \App\Support\Branding::faviconMime() }}" href="{{ \App\Support\Branding::faviconUrl() }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <x-theme.head />
    <style>[x-cloak]{display:none!important}</style>
</head>
<body class="vw-shell antialiased">
@php
    $steps = $steps ?? null;
    $stepKeys = $steps ? array_keys($steps) : [];
    $index = $index ?? 0;
@endphp
<div class="relative min-h-screen overflow-hidden">
    <div class="vw-guest-bg pointer-events-none absolute inset-0"></div>
    <header class="vw-guest-header relative z-10 flex! items-center justify-between bg-vw-ink px-4 py-4 sm:px-8">
        <div class="flex items-center gap-3">
            <img src="{{ \App\Support\Branding::logoUrl() }}" alt="" class="vw-brand-logo h-9 w-9 rounded-lg vw-brand-tile">
            <span class="text-lg font-semibold text-white">Vereinswerk</span>
        </div>
        <span class="text-sm text-white/80">Einrichtung</span>
    </header>

    <main class="relative z-10 mx-auto w-full {{ ($step ?? null) === 'appearance' ? 'max-w-7xl' : 'max-w-4xl' }} px-4 py-6 sm:px-8 sm:py-8">
        @if($steps)
            {{-- Fortschritt --}}
            <nav aria-label="Fortschritt" class="mb-6">
                <p class="mb-2 text-sm font-medium text-slate-600 sm:hidden">Schritt {{ $index + 1 }} von {{ count($steps) }}: {{ $steps[$stepKeys[$index]] }}</p>
                <div class="h-2 w-full overflow-hidden rounded-full bg-white/70 ring-1 ring-vw-line">
                    <div class="h-full rounded-full bg-vw-deep transition-all duration-300" style="width: {{ round(($index + 1) / count($steps) * 100) }}%"></div>
                </div>
                <ol class="mt-3 hidden justify-between gap-1 text-xs sm:flex">
                    @foreach($steps as $key => $title)
                        @php($i = $loop->index)
                        <li class="flex min-w-0 flex-1 items-center gap-2 {{ $i === $index ? 'font-semibold text-vw-ink' : ($i < $index ? 'text-vw-deep' : 'text-slate-400') }}" @if($i === $index) aria-current="step" @endif>
                            <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full border text-[0.7rem] {{ $i < $index ? 'border-vw-deep bg-vw-deep text-white' : ($i === $index ? 'border-vw-deep bg-white text-vw-deep' : 'border-vw-line bg-white') }}">
                                @if($i < $index)&#10003;@else{{ $i + 1 }}@endif
                            </span>
                            <span class="truncate">{{ $title }}</span>
                        </li>
                    @endforeach
                </ol>
            </nav>
        @endif

        @if (session('error'))
            <x-ui.alert type="error">{{ session('error') }}</x-ui.alert>
        @endif
        @if (session('success'))
            <x-ui.alert type="success">{{ session('success') }}</x-ui.alert>
        @endif
        @if ($errors->any())
            <x-ui.alert type="warning">Bitte die markierten Angaben prüfen ({{ $errors->count() }} {{ $errors->count() === 1 ? 'Hinweis' : 'Hinweise' }}).</x-ui.alert>
        @endif

        @yield('content')
    </main>
</div>
</body>
</html>
