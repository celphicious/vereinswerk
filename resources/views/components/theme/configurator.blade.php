{{--
  Farbschema-Konfigurator: Preset-Galerie, eigenes Schema (Primär-/Akzentfarbe mit Auto-Ableitung und
  Feinjustierung), Sidebar-Stil, Eckenradius, Kontrastprüfung, Live-Vorschau, Export/Import.

  Props:
    current      Array wie ThemeService::current() (Standard: aktuell gespeichertes Schema)
    action       POST-URL zum Speichern (Felder: preset, colors[token], primary, accent, sidebar_style, radius)
    resetAction  optional: POST-URL für "Zurücksetzen"
    deriveUrl    GET-URL, die zu primary/accent die Palette als JSON liefert (route 'appearance.derive')
    clubName, tagline  optional für die Vorschau
    submitLabel  Beschriftung des Speichern-Buttons
    enctype      optional, z. B. multipart/form-data (Slot-Inhalt mit Datei-Upload)
    (Slot)       zusätzlicher Formularinhalt unterhalb des Konfigurators (z. B. Logo-Upload, Navigation)
    showActions  false = keine Buttons/kein <form>-Submit (Eltern-Formular übernimmt, Felder sind trotzdem enthalten)
--}}
@props([
    'current' => null,
    'action' => null,
    'resetAction' => null,
    'deriveUrl' => null,
    'clubName' => null,
    'tagline' => null,
    'submitLabel' => 'Farbschema speichern',
    'showActions' => true,
    'enctype' => null,
])
@php
    $theme = app(\App\Services\ThemeService::class);
    $current ??= $theme->current();
    $config = [
        'presets' => $theme->presets(),
        'current' => $current,
        'tokens' => \App\Services\ThemeService::TOKENS,
        'pairs' => \App\Services\ThemeService::contrastPairs(),
        'sidebarStyles' => \App\Services\ThemeService::SIDEBAR_STYLES,
        'radii' => \App\Services\ThemeService::RADII,
        'deriveUrl' => $deriveUrl,
    ];
@endphp
<form
    method="POST"
    action="{{ $action }}"
    @if($enctype) enctype="{{ $enctype }}" @endif
    x-data="vwTheme(@js($config))"
    {{ $attributes->class('vw-theme-configurator') }}
>
    @csrf
    <input type="hidden" name="preset" :value="preset">
    <input type="hidden" name="primary" :value="primary">
    <input type="hidden" name="accent" :value="accent">
    <input type="hidden" name="sidebar_style" :value="sidebar">
    <input type="hidden" name="radius" :value="radius">
    <template x-for="(value, token) in colors" :key="token">
        <input type="hidden" :name="`colors[${token}]`" :value="value">
    </template>

    <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_minmax(0,34rem)]">
        <div class="space-y-5">
            <section class="vw-panel p-5">
                <h2 class="text-base font-semibold text-vw-ink">Farbschema</h2>
                <p class="mb-3 text-sm text-slate-500">Wähle eine Vorlage oder gestalte darunter ein eigenes Schema.</p>
                <x-theme.preset-gallery />
            </section>

            <section class="vw-panel p-5">
                <h2 class="text-base font-semibold text-vw-ink">Eigenes Schema</h2>
                <p class="mb-3 text-sm text-slate-500">Aus ein bis zwei Grundfarben wird automatisch die komplette Palette abgeleitet.</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="vw-label" for="vw-primary">Primärfarbe</label>
                        <div class="flex items-center gap-2">
                            <input id="vw-primary" type="color" x-model="primary" @input="baseChanged()" class="h-10 w-14 cursor-pointer rounded-lg border border-vw-line bg-white p-1">
                            <input type="text" x-model="primary" @input="baseChanged()" maxlength="7" class="vw-input !w-28 font-mono text-sm" aria-label="Primärfarbe als Hex-Wert">
                        </div>
                    </div>
                    <div>
                        <label class="vw-label" for="vw-accent">Akzentfarbe</label>
                        <div class="flex items-center gap-2">
                            <input id="vw-accent" type="color" x-model="accent" @input="baseChanged()" class="h-10 w-14 cursor-pointer rounded-lg border border-vw-line bg-white p-1">
                            <input type="text" x-model="accent" @input="baseChanged()" maxlength="7" class="vw-input !w-28 font-mono text-sm" aria-label="Akzentfarbe als Hex-Wert">
                        </div>
                    </div>
                </div>
                <p class="mt-2 text-xs text-slate-500">Zu helle Farben werden beim Ableiten leicht abgedunkelt, damit weißer Text darauf lesbar bleibt.</p>

                <button type="button" class="mt-4 text-sm font-semibold text-vw-deep hover:underline" @click="showAdvanced = !showAdvanced" :aria-expanded="showAdvanced">
                    <span x-text="showAdvanced ? 'Feinjustierung ausblenden' : 'Alle Farben einzeln anpassen'"></span>
                </button>
                <div x-show="showAdvanced" x-cloak class="mt-3 grid gap-3 sm:grid-cols-2">
                    <template x-for="(label, token) in tokens" :key="token">
                        <div class="flex items-center gap-2">
                            <input type="color" :value="colors[token]" @input="tokenChanged(token, $event.target.value.toUpperCase())" class="h-9 w-12 shrink-0 cursor-pointer rounded-lg border border-vw-line bg-white p-1" :aria-label="label">
                            <div class="min-w-0">
                                <div class="truncate text-sm font-medium text-vw-ink" x-text="label"></div>
                                <div class="font-mono text-xs text-slate-500" x-text="colors[token]"></div>
                            </div>
                        </div>
                    </template>
                </div>
            </section>

            <section class="vw-panel p-5">
                <h2 class="text-base font-semibold text-vw-ink">Sidebar &amp; Ecken</h2>
                <div class="mt-3 grid gap-4 sm:grid-cols-2">
                    <div>
                        <span class="vw-label">Sidebar-Stil</span>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="(label, key) in sidebarStyles" :key="key">
                                <button type="button" @click="sidebar = key" class="rounded-lg border px-3 py-1.5 text-sm font-medium transition"
                                    :class="sidebar === key ? 'border-vw-deep bg-vw-deep text-white' : 'border-vw-line bg-white text-vw-ink hover:border-vw-soft'"
                                    :aria-pressed="sidebar === key" x-text="label"></button>
                            </template>
                        </div>
                    </div>
                    <div>
                        <span class="vw-label">Eckenradius</span>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="(label, key) in radii" :key="key">
                                <button type="button" @click="radius = key" class="rounded-lg border px-3 py-1.5 text-sm font-medium transition"
                                    :class="radius === key ? 'border-vw-deep bg-vw-deep text-white' : 'border-vw-line bg-white text-vw-ink hover:border-vw-soft'"
                                    :aria-pressed="radius === key" x-text="label"></button>
                            </template>
                        </div>
                    </div>
                </div>
            </section>

            <section class="vw-panel p-5">
                <h2 class="text-base font-semibold text-vw-ink">Lesbarkeit (WCAG AA)</h2>
                <div x-show="failing.length" x-cloak class="mt-2 rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900" role="alert">
                    <strong>Achtung:</strong> Einige Farbkombinationen sind schwer lesbar (Mindestkontrast nicht erreicht):
                    <ul class="mt-1 list-disc pl-5">
                        <template x-for="c in failing" :key="c.label">
                            <li><span x-text="c.label"></span> – <span x-text="c.ratio.toFixed(2)"></span>:1 (benötigt <span x-text="c.min"></span>:1)</li>
                        </template>
                    </ul>
                </div>
                <p x-show="!failing.length" class="mt-2 text-sm text-emerald-800">Alle geprüften Kombinationen erfüllen den Mindestkontrast.</p>
                <details class="mt-2 text-sm text-slate-600">
                    <summary class="cursor-pointer font-medium text-vw-deep">Alle Prüfungen anzeigen</summary>
                    <ul class="mt-2 space-y-1">
                        <template x-for="c in checks" :key="c.label">
                            <li class="flex justify-between gap-3"><span x-text="c.label"></span><span :class="c.ok ? 'text-emerald-800' : 'font-semibold text-red-700'" x-text="c.ratio.toFixed(2) + ':1 ' + (c.ok ? 'OK' : 'zu niedrig')"></span></li>
                        </template>
                    </ul>
                </details>
            </section>

            <section class="vw-panel p-5">
                <h2 class="text-base font-semibold text-vw-ink">Export &amp; Import</h2>
                <p class="mb-3 text-sm text-slate-500">Schema als JSON-Datei sichern oder von einer anderen Installation übernehmen.</p>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" class="vw-btn vw-btn-ghost !py-2 !text-sm" @click="download()">Schema exportieren</button>
                    <label class="vw-btn vw-btn-ghost !py-2 !text-sm cursor-pointer">
                        Datei importieren
                        <input type="file" accept="application/json,.json" class="sr-only" @change="importFile($event)">
                    </label>
                </div>
                <textarea x-model="importText" rows="3" class="vw-input mt-3 font-mono text-xs" placeholder="… oder JSON hier einfügen" aria-label="Schema-JSON einfügen"></textarea>
                <button type="button" class="vw-btn vw-btn-ghost mt-2 !py-2 !text-sm" @click="importJson(importText)" :disabled="!importText.trim()">JSON übernehmen</button>
                <p x-show="importError" x-cloak class="mt-2 text-sm text-red-700" x-text="importError" role="alert"></p>
                <p x-show="notice" x-cloak class="mt-2 text-sm text-emerald-800" x-text="notice"></p>
            </section>
        </div>

        <div>
            <div class="xl:sticky xl:top-20 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-semibold text-vw-ink">Vorschau <span class="text-sm font-normal text-slate-500">· <span x-text="presetName"></span></span></h2>
                </div>
                <x-theme.preview :club-name="$clubName" :tagline="$tagline" />

                @if($showActions)
                    <div class="vw-form-actions !pt-1">
                        <button type="submit" class="vw-btn vw-btn-primary">{{ $submitLabel }}</button>
                        @if($resetAction)
                            <button type="submit" formaction="{{ $resetAction }}" class="vw-btn vw-btn-ghost" onclick="return confirm('Erscheinungsbild auf das Standardschema „Ozean“ zurücksetzen?')">Zurücksetzen</button>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
    {{ $slot }}
</form>
