@extends('layouts.setup')
@section('title', 'Erscheinungsbild')
@section('content')
<div class="mb-4">
    <h1 class="text-xl font-semibold text-vw-ink">Erscheinungsbild</h1>
    <p class="mt-1 text-sm text-slate-500">Wähle ein Farbschema und lade bei Bedarf dein Logo hoch. Du kannst beides später unter „Erscheinungsbild“ ändern.</p>
</div>

<x-theme.configurator
    :current="$current"
    :action="route('setup.save', 'appearance')"
    :derive-url="route('setup.derive')"
    :club-name="$clubName"
    :tagline="$tagline"
    :show-actions="false"
    enctype="multipart/form-data"
>
    <section class="vw-panel mt-5 p-5" x-data="{ logo: @js($logoUrl), pick(e) { const f = e.target.files[0]; if (f) { this.logo = URL.createObjectURL(f); } } }">
        <h2 class="text-base font-semibold text-vw-ink">Logo <span class="text-sm font-normal text-slate-500">(optional)</span></h2>
        <p class="mb-3 text-sm text-slate-500">SVG, PNG, JPG oder WebP, höchstens 2 MB. Für PDF-Rechnungen eignet sich ein PNG; eine PNG-Version zu einem SVG-Logo kannst du später ergänzen.</p>
        <div class="flex flex-wrap items-center gap-4">
            <div class="flex h-20 w-20 items-center justify-center overflow-hidden rounded-xl border border-vw-line bg-white">
                <template x-if="logo"><img :src="logo" alt="Logo-Vorschau" class="max-h-full max-w-full object-contain"></template>
                <span x-show="!logo" class="text-xs text-slate-400">kein Logo</span>
            </div>
            <div class="min-w-0 flex-1">
                <input type="file" name="logo" id="logo" accept=".svg,.png,.jpg,.jpeg,.webp,image/*" @change="pick($event)" class="block w-full text-sm">
                @error('logo')<p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                <label class="mt-3 inline-flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="club_logo_tile" value="1" @checked(old('club_logo_tile', $logoTile)) class="rounded border-vw-line text-vw-deep">
                    Logo auf weißer Kachel darstellen (bei dunklen oder transparenten Logos)
                </label>
            </div>
        </div>
    </section>

    <div class="vw-panel mt-5 p-5"><x-setup.nav :back-link="route('setup.step', 'club')" /></div>
</x-theme.configurator>
@endsection
