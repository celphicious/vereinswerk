@extends('layouts.app')

@section('title', 'Erscheinungsbild · '.config('app.name', 'Vereinswerk'))
@section('heading', 'Erscheinungsbild')
@section('subheading', 'Farbschema, Logo und Vereinsname')

@section('content')
@php($tab = request('tab') === 'branding' ? 'branding' : 'theme')
<div x-data="{ tab: @js($tab) }">
    <ul class="vw-tabs nav" role="tablist">
        <li class="nav-item"><button type="button" role="tab" class="nav-link" :class="{ 'active': tab === 'theme' }" :aria-selected="tab === 'theme'" @click="tab = 'theme'">Farbschema</button></li>
        <li class="nav-item"><button type="button" role="tab" class="nav-link" :class="{ 'active': tab === 'branding' }" :aria-selected="tab === 'branding'" @click="tab = 'branding'">Logo &amp; Name</button></li>
    </ul>

    <div x-show="tab === 'theme'" @if($tab !== 'theme') x-cloak @endif>
        <x-theme.configurator
            :current="$current"
            :action="route('appearance.theme')"
            :reset-action="route('appearance.reset')"
            :derive-url="route('appearance.derive')"
            :club-name="old('club_name', $branding['club_name'])"
            :tagline="\App\Support\Branding::tagline()"
        />
    </div>

    <div x-show="tab === 'branding'" @if($tab !== 'branding') x-cloak @endif>
        <form
            method="POST"
            action="{{ route('appearance.branding') }}"
            enctype="multipart/form-data"
            class="vw-form grid gap-5 xl:grid-cols-[minmax(0,1fr)_minmax(0,22rem)]"
            x-data="{
                name: @js(old('club_name', $branding['club_name'])),
                tagline: @js(old('club_tagline', $branding['club_tagline'] ?: \App\Support\Branding::DEFAULT_TAGLINE)),
                tile: @js((bool) old('club_logo_tile', $branding['logo_tile'])),
                logo: @js($branding['logo_url']),
                pick(e) { const f = e.target.files[0]; if (f) { this.logo = URL.createObjectURL(f); } },
            }"
        >
            @csrf
            <div class="space-y-5">
                <section class="vw-panel p-5">
                    <h2 class="text-base font-semibold text-vw-ink">Name</h2>
                    <div class="mt-3 grid gap-4 md:grid-cols-2">
                        <div class="md:col-span-2">
                            <label class="vw-label" for="club_name">Vereinsname</label>
                            <input type="text" id="club_name" name="club_name" class="vw-input" required maxlength="120" x-model="name" value="{{ old('club_name', $branding['club_name']) }}">
                        </div>
                        <div>
                            <label class="vw-label" for="club_short_name">Kurzname <span class="font-normal text-slate-500">(optional)</span></label>
                            <input type="text" id="club_short_name" name="club_short_name" class="vw-input" maxlength="40" value="{{ old('club_short_name', $branding['club_short_name']) }}">
                        </div>
                        <div>
                            <label class="vw-label" for="club_tagline">Untertitel</label>
                            <input type="text" id="club_tagline" name="club_tagline" class="vw-input" maxlength="80" x-model="tagline" placeholder="{{ \App\Support\Branding::DEFAULT_TAGLINE }}">
                            <p class="mt-1 text-xs text-slate-500">Erscheint unter dem Namen in der Sidebar. Leer = Standardtext.</p>
                        </div>
                    </div>
                </section>

                <section class="vw-panel p-5">
                    <h2 class="text-base font-semibold text-vw-ink">Logo</h2>
                    <p class="mb-3 text-sm text-slate-500">SVG, PNG, JPG oder WebP, höchstens 2 MB. SVG-Dateien werden beim Hochladen von Skripten und externen Verweisen bereinigt.</p>
                    <div class="flex flex-wrap items-center gap-4">
                        <span :class="tile ? 'vw-brand-tile rounded-xl' : 'rounded-xl bg-vw-mist'" class="flex h-16 w-16 items-center justify-center border border-vw-line">
                            <img :src="logo" alt="Aktuelles Logo" class="vw-brand-logo max-h-full max-w-full">
                        </span>
                        <div>
                            <input type="file" name="logo" id="logo" accept=".svg,.png,.jpg,.jpeg,.webp,image/svg+xml,image/png,image/jpeg,image/webp" class="text-sm" @change="pick($event)">
                            @if($branding['has_logo'])
                                <label class="mt-2 flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remove_logo" value="1"> Eigenes Logo entfernen (Standardlogo verwenden)</label>
                            @endif
                        </div>
                    </div>
                    <label class="mt-4 flex items-start gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="club_logo_tile" value="1" class="mt-1" x-model="tile">
                        <span>Logo auf weißer Kachel anzeigen <span class="block text-xs text-slate-500">Empfohlen bei dunkler Sidebar, wenn das Logo dunkle oder transparente Anteile hat.</span></span>
                    </label>

                    <div class="mt-5 border-t border-vw-line pt-4">
                        <label class="vw-label" for="logo_raster">PNG-Version für PDF &amp; E-Mail <span class="font-normal text-slate-500">(optional)</span></label>
                        <input type="file" name="logo_raster" id="logo_raster" accept=".png,.jpg,.jpeg,image/png,image/jpeg" class="text-sm">
                        <p class="mt-1 text-xs text-slate-500">
                            Rechnungen, Etiketten und E-Mails brauchen ein Rasterbild. Bei einem SVG-Logo hier eine PNG-Version hinterlegen,
                            sonst wird dort das Vereinswerk-Standardlogo verwendet. @if($branding['has_raster'])<strong>Aktuell hinterlegt.</strong>@endif
                        </p>
                    </div>
                </section>

                <section class="vw-panel p-5">
                    <h2 class="text-base font-semibold text-vw-ink">Favicon</h2>
                    <p class="mb-3 text-sm text-slate-500">Ohne eigenes Favicon wird das Logo (SVG/PNG) verwendet. Erlaubt: SVG, PNG, ICO.</p>
                    <input type="file" name="favicon" id="favicon" accept=".svg,.png,.ico,image/svg+xml,image/png,image/x-icon" class="text-sm">
                    @if($branding['has_favicon'])
                        <label class="mt-2 flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remove_favicon" value="1"> Eigenes Favicon entfernen</label>
                    @endif
                </section>

                <div class="vw-form-actions">
                    <button type="submit" class="vw-btn vw-btn-primary">Logo &amp; Name speichern</button>
                </div>
            </div>

            <div>
                <div class="xl:sticky xl:top-20">
                    <h2 class="mb-2 text-base font-semibold text-vw-ink">Vorschau Sidebar</h2>
                    <div class="vw-sidebar rounded-2xl p-4">
                        <div class="vw-sidebar-brand flex items-center gap-3">
                            <img :src="logo" alt="" :class="tile ? 'vw-brand-tile h-11 w-11 rounded-xl' : 'h-11 w-auto max-w-[8rem]'" class="vw-brand-logo">
                            <div class="min-w-0">
                                <div class="truncate text-sm font-semibold tracking-wide" x-text="name"></div>
                                <div class="vw-sidebar-sub truncate text-xs" x-text="tagline || @js(\App\Support\Branding::DEFAULT_TAGLINE)"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
