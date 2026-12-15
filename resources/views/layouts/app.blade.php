<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" {!! app(\App\Services\ThemeService::class)->htmlAttributes() !!}>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', config('app.name', 'Vereinswerk'))</title>

    <link rel="icon" type="{{ \App\Support\Branding::faviconMime() }}" href="{{ \App\Support\Branding::faviconUrl() }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">

    {{-- DM Sans und Font Awesome werden lokal über Vite gebündelt (keine externen Font-Server). --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <x-theme.head />
    <link rel="stylesheet" href="{{ asset('css/bootstrap-table-expandable.css') }}">

    @stack('headstyle')

    <style>[x-cloak]{display:none!important}</style>
</head>
<body class="vw-shell antialiased" x-data="{ sidebarOpen: false }">
@php
    $brandName = \App\Support\Branding::clubName();
    $brandLogo = \App\Support\Branding::logoUrl();
    $brandTagline = \App\Support\Branding::tagline();
    $brandTile = \App\Support\Branding::logoTile();
    $current = trim(request()->path(), '/');
    $is = fn (string ...$needles) => collect($needles)->contains(fn ($n) => $current === $n || str_starts_with($current, $n.'/'));
@endphp

@auth
<div class="min-h-screen lg:grid lg:grid-cols-[17.5rem_1fr]">
    {{-- Mobile overlay --}}
    <div
        x-cloak
        x-show="sidebarOpen"
        x-transition.opacity
        class="fixed inset-0 z-40 bg-vw-ink/40 lg:hidden"
        @click="sidebarOpen = false"
    ></div>

    <aside
        class="vw-sidebar fixed inset-y-0 left-0 z-50 flex w-[17.5rem] -translate-x-full flex-col px-4 py-5 transition-transform duration-200 lg:sticky lg:top-0 lg:h-screen lg:translate-x-0"
        :class="{ 'translate-x-0': sidebarOpen }"
    >
        <a href="{{ url('/home') }}" class="vw-sidebar-brand mb-4 flex shrink-0 items-center gap-3 px-2 no-underline">
            <img src="{{ $brandLogo }}" alt="{{ $brandName }}" @class(['vw-brand-logo', 'h-11 w-11 rounded-xl vw-brand-tile' => $brandTile, 'h-11 w-auto max-w-[8rem]' => !$brandTile])>
            <div class="min-w-0">
                <div class="text-sm font-semibold tracking-wide">{{ $brandName }}</div>
                @if($brandTagline !== '')
                    <div class="vw-sidebar-sub text-xs">{{ $brandTagline }}</div>
                @endif
            </div>
        </a>

        <nav class="vw-sidebar-nav flex min-h-0 flex-1 flex-col gap-3 overflow-hidden px-1">
            <div>
                <p class="mb-1 px-2 vw-sidebar-label text-[0.65rem] font-semibold uppercase tracking-[0.14em]">Übersicht</p>
                <div class="space-y-0.5">
                    <x-nav.link href="{{ url('/home') }}" icon="layout-dashboard" :active="$is('home') || $current === ''" tip="Zentrale Einstiegsseite">Dashboard</x-nav.link>
                </div>
            </div>

            <div>
                <p class="mb-1 px-2 vw-sidebar-label text-[0.65rem] font-semibold uppercase tracking-[0.14em]">Mitglieder</p>
                <div class="space-y-0.5">
                    <x-nav.link href="{{ url('/members') }}" icon="users" :active="$is('members', 'editMember', 'showPerson', 'editPerson', 'createPerson')" tip="Mitgliederstammdaten pflegen">Mitglieder</x-nav.link>
                    <x-nav.link href="{{ url('/createMember') }}" icon="user-plus" :active="$is('createMember')" tip="Neues Mitglied anlegen (Mitgliedsart im Formular wählen)">Mitglied anlegen</x-nav.link>
                    <x-nav.link href="{{ url('/tasks') }}" icon="list-checks" :active="$is('tasks')" tip="Wiedervorlagen und Aufgaben">Aufgaben</x-nav.link>
                    <x-nav.link href="{{ url('/debkreds') }}" icon="credit-card" :active="$is('debkreds')" tip="Debitoren und Kreditoren verwalten">Debitoren / Kreditoren</x-nav.link>
                </div>
            </div>

            <div>
                <p class="mb-1 px-2 vw-sidebar-label text-[0.65rem] font-semibold uppercase tracking-[0.14em]">Finanzen</p>
                <div class="space-y-0.5">
                    <x-nav.link href="{{ url('/billing') }}" icon="file-text" :active="$is('billing', 'editBill', 'editFees', 'editRNumbers', 'editBillSettings', 'editAccounts', 'createBill', 'genBills')" tip="Rechnungen erzeugen und verwalten">Rechnungswesen</x-nav.link>
                    <x-nav.link href="{{ url('/openItems') }}" icon="alert-circle" :active="$is('openItems')" tip="Unbezahlte Rechnungen und Mahnwesen">Offene Posten</x-nav.link>
                    <x-nav.link href="{{ url('/paymentMatch') }}" icon="banknote" :active="$is('paymentMatch')" tip="Kontoauszug mit Rechnungen abgleichen">Zahlungsabgleich</x-nav.link>
                    @if(\App\Support\SepaIbanSettings::checksEnabled())
                        <x-nav.link href="{{ url('/sepaMandates') }}" icon="credit-card" :active="$is('sepaMandates')" tip="SEPA-Mandate dokumentieren (ohne Einzug)">SEPA-Mandate</x-nav.link>
                    @endif
                    <x-nav.link href="{{ url('/memberTypes') }}" icon="tags" :active="$is('memberTypes')" tip="Mitgliedsarten, Beiträge und Vorlagen">Mitgliedsarten</x-nav.link>
                    <x-nav.link href="{{ url('/contributionChanges') }}" icon="trending-up" :active="$is('contributionChanges')" tip="Mitgliedstyp und Beitrag ab Stichtag">Beitragsänderungen</x-nav.link>
                    <x-nav.link href="{{ url('/journal') }}" icon="book-open" :active="$is('journal')" tip="Buchungsjournal und Exporte">Buchungsjournal</x-nav.link>
                </div>
            </div>

            <div>
                <p class="mb-1 px-2 vw-sidebar-label text-[0.65rem] font-semibold uppercase tracking-[0.14em]">Kommunikation</p>
                <div class="space-y-0.5">
                    <x-nav.link href="{{ url('/dispatch') }}" icon="mail" :active="$is('dispatch', 'previewMail', 'showMail', 'sendMail')" tip="Serienmails mit Anhängen versenden">Mailversand</x-nav.link>
                    <x-nav.link href="{{ url('/documents') }}" icon="folder-open" :active="$is('documents')" tip="Satzung, Protokolle und Mail-Anhänge">Dokumente</x-nav.link>
                    <x-nav.link href="{{ url('/dispatchCockpit') }}" icon="send" :active="$is('dispatchCockpit')" tip="Versandstatus und Nachfass-Liste">Versand-Cockpit</x-nav.link>
                    <x-nav.link href="{{ url('/mailTemplates') }}" icon="file-pen" :active="$is('mailTemplates')" tip="Wiederverwendbare Mailtexte">Vorlagen</x-nav.link>
                </div>
            </div>

            <div>
                <p class="mb-1 px-2 vw-sidebar-label text-[0.65rem] font-semibold uppercase tracking-[0.14em]">System</p>
                <div class="space-y-0.5">
                    <x-nav.link href="{{ url('/admins') }}" icon="user-cog" :active="$is('admins', 'editAdmin', 'systemSettings')" tip="Benutzerkonten und Systemkonfiguration">Adminverwaltung</x-nav.link>
                    <x-nav.link href="{{ url('/appearance') }}" icon="palette" :active="$is('appearance')" tip="Farbschema, Logo und Vereinsname anpassen">Erscheinungsbild</x-nav.link>
                    <x-nav.link href="{{ url('/backups') }}" icon="database-backup" :active="$is('backups')" tip="Datensicherung und Wiederherstellung">Backups</x-nav.link>
                </div>
            </div>
        </nav>

        <div class="vw-sidebar-divider mt-auto shrink-0 border-t px-2 pt-3">
            <div class="vw-sidebar-sub mb-2 text-xs">
                <div class="font-semibold" style="color: var(--vw-sidebar-fg)">{{ Auth::user()->name }}</div>
                <div class="truncate">{{ Auth::user()->email }}</div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="vw-nav-link w-full">
                    <i data-lucide="log-out" class="h-4 w-4"></i>
                    Abmelden
                </button>
            </form>
        </div>
    </aside>

    <div class="min-w-0">
        <header class="vw-topbar sticky top-0 z-30 flex! items-center justify-between gap-3 px-4 py-3 sm:px-6">
            <div class="flex items-center gap-3">
                <button
                    type="button"
                    class="inline-flex rounded-xl border border-vw-line bg-white p-2 text-vw-ink lg:hidden"
                    @click="sidebarOpen = true"
                    aria-label="Menü öffnen"
                >
                    <i data-lucide="menu" class="h-5 w-5"></i>
                </button>
                <div>
                    <h1 class="text-lg font-semibold text-vw-ink sm:text-xl">@yield('heading', 'Vereinswerk')</h1>
                    @hasSection('subheading')
                        <p class="text-sm text-slate-500">@yield('subheading')</p>
                    @endif
                </div>
            </div>
            <div class="flex items-center gap-2">
                @yield('actions')
            </div>
        </header>

        <div class="space-y-4 px-4 py-4 sm:px-6">
            @include('layouts.partials.flash')
            <main>@yield('content')</main>
        </div>
    </div>
</div>
@else
<div class="relative min-h-screen overflow-hidden">
    <div class="vw-guest-bg pointer-events-none absolute inset-0"></div>
    <header class="vw-guest-header relative z-10 flex! items-center justify-between bg-vw-ink px-4 py-4 sm:px-8">
        <a href="{{ url('/') }}" class="vw-guest-header__brand flex items-center gap-3 no-underline">
            <img src="{{ $brandLogo }}" alt="{{ $brandName }}" @class(['vw-brand-logo', 'h-10 w-10 rounded-lg vw-brand-tile' => $brandTile, 'h-10 w-auto max-w-[8rem]' => !$brandTile])>
            <span class="text-lg font-semibold">{{ $brandName }}</span>
        </a>
        <div class="flex items-center gap-3 text-sm">
            <a href="{{ route('login') }}" class="vw-guest-header__link font-medium">Login</a>
            <a href="{{ route('createMember') }}" class="vw-btn vw-btn-primary vw-guest-header__cta !py-2 !text-sm">Aufnahmeformular</a>
        </div>
    </header>
    <div class="relative z-10 mx-auto w-full max-w-5xl px-4 py-6 sm:px-8">
        @include('layouts.partials.flash')
        @yield('content')
    </div>
</div>
@endauth

<div class="modalSpinner"></div>

{{--
  Page-Skripte (DataTables-CDN, Inits) erst nach dem Vite-Bundle.
  holdReady verhindert document.ready, bevor DataTables am Bundle-jQuery hängt.
--}}
<template id="vw-page-scripts">
    @stack('headscript')
</template>
<script type="module">
    // App-Bundle hält ready bereits (jquery-init); hier CDN + Page-Inits nachladen.
    const tpl = document.getElementById('vw-page-scripts');
    if (tpl) {
        const scripts = [...tpl.content.querySelectorAll('script')];
        for (const old of scripts) {
            await new Promise((resolve) => {
                const s = document.createElement('script');
                for (const attr of old.attributes) {
                    if (attr.name !== 'type') {
                        s.setAttribute(attr.name, attr.value);
                    }
                }
                if (old.src) {
                    s.onload = () => resolve();
                    s.onerror = () => {
                        console.error('Script failed:', old.src);
                        resolve();
                    };
                    document.body.appendChild(s);
                } else {
                    s.textContent = old.textContent;
                    document.body.appendChild(s);
                    resolve();
                }
            });
        }
        tpl.remove();
    }

    if (window.jQuery?.holdReady) {
        window.jQuery.holdReady(false);
    }
</script>
@stack('scripts')
</body>
</html>
