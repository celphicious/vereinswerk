{{--
  Live-Vorschau: Mini-Mockup der Anwendung (Sidebar, Kopfzeile, Tabelle, Buttons, Formularfeld, Status-Chips).
  Setzt die Theme-Variablen nur auf diesem Container – die Seite selbst bleibt unverändert.

  Benötigt ein umgebendes x-data="vwTheme({...})" mit `previewStyle`, `sidebar` und `radius`.
  Optional: :club-name, :tagline (Vorschau des Sidebar-Kopfes).
--}}
@props(['clubName' => null, 'tagline' => null])
@php
    $clubName ??= \App\Support\Branding::clubName();
    $tagline ??= \App\Support\Branding::tagline();
@endphp
<div
    {{ $attributes->class('vw-preview overflow-hidden rounded-2xl border border-vw-line bg-vw-mist shadow-sm') }}
    :style="previewStyle"
    :data-vw-sidebar="sidebar"
    :data-vw-radius="radius"
    aria-label="Live-Vorschau"
>
    <div class="flex min-h-[26rem]">
        <aside class="vw-sidebar flex w-40 shrink-0 flex-col gap-3 px-3 py-4 text-xs">
            <div class="flex items-center gap-2">
                <span class="vw-brand-tile flex h-8 w-8 items-center justify-center rounded-lg">
                    <img src="{{ \App\Support\Branding::logoUrl() }}" alt="" class="vw-brand-logo h-full w-full">
                </span>
                <div class="min-w-0 leading-tight">
                    <div class="vw-sidebar-brand truncate text-[0.7rem] font-semibold">{{ $clubName }}</div>
                    <div class="vw-sidebar-sub truncate text-[0.6rem]">{{ $tagline }}</div>
                </div>
            </div>
            <div>
                <p class="vw-sidebar-label mb-1 px-1 text-[0.55rem] font-semibold uppercase tracking-[0.14em]">Mitglieder</p>
                <a class="vw-nav-link is-active !py-1.5 !text-[0.72rem]" tabindex="-1"><span class="truncate">Mitglieder</span></a>
                <a class="vw-nav-link !py-1.5 !text-[0.72rem]" tabindex="-1"><span class="truncate">Aufgaben</span></a>
                <a class="vw-nav-link !py-1.5 !text-[0.72rem]" tabindex="-1"><span class="truncate">Rechnungen</span></a>
            </div>
        </aside>

        <div class="min-w-0 flex-1">
            <div class="vw-topbar flex items-center justify-between px-4 py-2.5">
                <div>
                    <div class="text-sm font-semibold text-vw-ink">Mitglieder</div>
                    <div class="text-[0.65rem] text-slate-500">128 Einträge</div>
                </div>
                <span class="vw-btn vw-btn-primary !px-3 !py-1.5 !text-xs">Mitglied anlegen</span>
            </div>

            <div class="space-y-3 p-4">
                <div class="vw-panel p-3">
                    <label class="vw-label !text-xs">Suche</label>
                    <input type="text" class="vw-input !py-1.5 !text-xs" value="Muster" readonly tabindex="-1">
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        <span class="vw-btn vw-btn-primary !px-3 !py-1.5 !text-xs">Speichern</span>
                        <span class="vw-btn vw-btn-ghost !px-3 !py-1.5 !text-xs">Abbrechen</span>
                        <span class="vw-btn vw-btn-accent !px-3 !py-1.5 !text-xs">Akzent</span>
                    </div>
                </div>

                <div class="vw-panel vw-table-wrap overflow-hidden">
                    <table class="table text-xs">
                        <thead>
                            <tr><th>Name</th><th>Art</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            <tr><td>Erika Mustermann</td><td>Vollmitglied</td><td><span class="vw-status-chip is-active">Aktiv</span></td></tr>
                            <tr><td>Max Beispiel</td><td>Fördermitglied</td><td><span class="vw-status-chip is-warn">Offen</span></td></tr>
                            <tr><td>Maria Muster</td><td>Ehrenmitglied</td><td><span class="vw-status-chip">Neu</span></td></tr>
                            <tr><td>Jan Probe</td><td>Vollmitglied</td><td><span class="vw-status-chip is-danger">Mahnung</span></td></tr>
                        </tbody>
                    </table>
                </div>

                <p class="text-xs text-slate-600">Ein <a href="#" class="font-semibold underline" tabindex="-1" @click.prevent>Link</a> im Fließtext und ein <span class="vw-status-chip is-accent">Akzent-Chip</span>.</p>
            </div>
        </div>
    </div>
</div>
