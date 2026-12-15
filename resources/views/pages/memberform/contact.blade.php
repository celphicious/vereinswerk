{{--
  Kontaktblock (Person) für das Mitglieder-Formular.
  Parameter: $prefix (Feldname-Präfix, z. B. 'mc' / 'bc'), $person (optional, Model), $showBirth (bool),
  $functionLabel, $withAddress (bool: optionale abweichende Adresse)
--}}
@php
    $p = $person ?? null;
    $anredeValue = old($prefix.'anrede', $p?->anrede ?? 'Herr');
@endphp
<div class="grid gap-x-4 md:grid-cols-2">
    <div class="mb-4">
        <label class="vw-label" for="{{ $prefix }}anrede">Anrede</label>
        <select id="{{ $prefix }}anrede" name="{{ $prefix }}anrede" class="vw-input">
            @foreach(['Herr', 'Frau'] as $anrede)
                <option value="{{ $anrede }}" @selected($anredeValue === $anrede)>{{ $anrede }}</option>
            @endforeach
        </select>
    </div>
    <x-form.input :name="$prefix.'titel'" label="Titel" :value="$p?->titel" placeholder="optional" />
    <x-form.input :name="$prefix.'vorname'" label="Vorname" :value="$p?->vorname" />
    <x-form.input :name="$prefix.'nachname'" label="Nachname" :value="$p?->nachname" />
    <x-form.input :name="$prefix.'funktion'" :label="$functionLabel ?? 'Funktion'" :value="$p?->funktion" placeholder="optional" />
    @if(!empty($showBirth))
        <div x-show="isPerson" x-cloak>
            <x-form.input :name="$prefix.'geburtsdatum'" type="date" label="Geburtsdatum" :value="optional($p?->geburtsdatum)->format('Y-m-d')" />
        </div>
    @endif
    <x-form.input :name="$prefix.'email'" type="email" label="E-Mail" :value="$p?->email" />
    <x-form.input :name="$prefix.'tel'" label="Telefon" :value="$p?->tel" placeholder="optional" />
    <x-form.input :name="$prefix.'mobil'" label="Mobil" :value="$p?->mobil" placeholder="optional" />
</div>
@if(!empty($withAddress))
    <p class="mb-2 text-xs text-slate-500">Abweichende Adresse des Kontakts (leer = Adresse der Organisation):</p>
    <div class="grid gap-x-4 md:grid-cols-3">
        <x-form.input :name="$prefix.'strasse'" label="Straße / Hausnr." />
        <x-form.input :name="$prefix.'plz'" label="PLZ" />
        <x-form.input :name="$prefix.'ort'" label="Ort" />
    </div>
@endif
