{{--
  Galerie der Farbschema-Presets als wählbare Karten mit Mini-Vorschau.

  Benötigt ein umgebendes x-data="vwTheme({...})" (siehe <x-theme.configurator>), das
  `presets`, `preset`, `selectPreset(id)` und `miniStyle(preset)` bereitstellt.
--}}
<div {{ $attributes->class('grid gap-3 sm:grid-cols-2 xl:grid-cols-3') }} role="radiogroup" aria-label="Farbschema wählen">
    <template x-for="[id, p] in Object.entries(presets)" :key="id">
        <button
            type="button"
            role="radio"
            :aria-checked="preset === id"
            @click="selectPreset(id)"
            class="group rounded-2xl border bg-white p-2.5 text-left transition focus:outline-none focus-visible:ring-2 focus-visible:ring-vw-deep"
            :class="preset === id ? 'border-vw-deep ring-2 ring-vw-deep/30' : 'border-vw-line hover:border-vw-soft'"
        >
            <div class="flex h-24 overflow-hidden rounded-xl border border-vw-line" :style="miniStyle(p)" :data-vw-sidebar="p.sidebar_style">
                <div class="vw-sidebar w-9 shrink-0 px-1.5 py-2">
                    <div class="mb-2 h-3 w-3 rounded-sm bg-white/90"></div>
                    <div class="mb-1 h-1.5 rounded-full" style="background: var(--vw-sidebar-active)"></div>
                    <div class="mb-1 h-1.5 rounded-full" style="background: var(--vw-sidebar-hover)"></div>
                    <div class="h-1.5 rounded-full" style="background: var(--vw-sidebar-hover)"></div>
                </div>
                <div class="flex min-w-0 flex-1 flex-col gap-1.5 bg-vw-mist p-2">
                    <div class="h-2 w-2/3 rounded-full bg-vw-ink"></div>
                    <div class="mt-auto flex items-center gap-1.5">
                        <span class="inline-flex items-center rounded-md px-2 py-1 text-[0.6rem] font-semibold leading-none text-white" style="background: var(--vw-deep)">Button</span>
                        <span class="vw-status-chip is-accent !px-1.5 !py-0.5 !text-[0.55rem]">Chip</span>
                    </div>
                    <div class="flex gap-1">
                        <template x-for="t in ['ink','deep','bright','soft','accent']" :key="t">
                            <span class="h-2.5 w-2.5 rounded-full border border-black/10" :style="`background: ${p.colors[t]}`"></span>
                        </template>
                    </div>
                </div>
            </div>
            <div class="mt-2 flex items-center justify-between gap-2 px-0.5">
                <span class="text-sm font-semibold text-vw-ink" x-text="p.name"></span>
                <span x-show="preset === id" x-cloak class="text-xs font-semibold text-vw-deep">Aktiv</span>
            </div>
            <p class="mt-0.5 px-0.5 text-xs leading-snug text-slate-500" x-text="p.description"></p>
        </button>
    </template>
</div>
