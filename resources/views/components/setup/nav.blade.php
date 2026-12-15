{{--
  Navigation unter jedem Schritt: Zurück (speichert Eingaben als Entwurf in der Session), optional Überspringen, Weiter.
  Props: back (bool), backLink (Zurück als Link statt Submit, z. B. bei Datei-Uploads), previous (URL für backLink),
         next (Beschriftung), skip (Beschriftung des Überspringen-Buttons)
--}}
@props(['back' => true, 'backLink' => null, 'next' => 'Weiter', 'skip' => null, 'nextDisabled' => false])
<div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-vw-line pt-5">
    <div>
        @if($back && $backLink)
            <a href="{{ $backLink }}" class="vw-btn vw-btn-ghost">&larr; Zurück</a>
        @elseif($back)
            <button type="submit" name="back" value="1" formnovalidate class="vw-btn vw-btn-ghost">&larr; Zurück</button>
        @endif
    </div>
    <div class="flex flex-wrap items-center gap-3">
        @if($skip)
            <button type="submit" name="skip" value="1" formnovalidate class="vw-btn vw-btn-ghost">{{ $skip }}</button>
        @endif
        <button type="submit" class="vw-btn vw-btn-primary" @disabled($nextDisabled)>{{ $next }} &rarr;</button>
    </div>
</div>
