@props([
    'context' => 'dispatch', // dispatch|reminders|both
    'open' => false,
    'title' => 'Verfügbare Platzhalter',
])

@php
    $dispatch = \App\Support\MailPlaceholders::forDispatch();
    $reminders = \App\Support\MailPlaceholders::forReminders();
@endphp

<details
    {{ $attributes->merge(['class' => 'group rounded-lg border border-slate-200 bg-slate-50/80 px-4 py-3 text-sm text-slate-600']) }}
    @if($open) open @endif
>
    <summary class="cursor-pointer list-none font-semibold text-vw-ink marker:content-none [&::-webkit-details-marker]:hidden">
        <span class="inline-flex items-center gap-2">
            <i class="fas fa-chevron-right text-xs text-slate-400 transition-transform group-open:rotate-90" aria-hidden="true"></i>
            {{ $title }}
            <span class="text-xs font-normal text-slate-400">(aufklappen)</span>
        </span>
    </summary>

    <div class="mt-3 border-t border-slate-200 pt-3">
        <p class="text-xs text-slate-500">
            Schreibweise exakt mit doppelten geschweiften Klammern.
            @if(in_array($context, ['dispatch', 'both'], true))
                Personenbezogene Platzhalter werden beim Versand je Empfänger einzeln ersetzt (keine CC-Kopien).
            @endif
        </p>

        @if(in_array($context, ['dispatch', 'both'], true))
            <ul class="mt-2 space-y-1">
                @foreach($dispatch as $token => $label)
                    <li>
                        <code class="rounded bg-white px-1.5 py-0.5 text-xs font-semibold text-vw-deep ring-1 ring-slate-200">{{ $token }}</code>
                        <span class="text-slate-600"> – {{ $label }}</span>
                    </li>
                @endforeach
            </ul>
        @endif

        @if($context === 'both')
            <p class="mt-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Nur Mahnwesen (Offene Posten)</p>
            <p class="mt-1 text-xs text-slate-500">Diese Platzhalter greifen in den Mahn-Textbausteinen unter Rechnungseinstellungen, nicht automatisch im Mailversand.</p>
            <ul class="mt-2 space-y-1">
                @foreach($reminders as $token => $label)
                    <li>
                        <code class="rounded bg-white px-1.5 py-0.5 text-xs font-semibold text-slate-700 ring-1 ring-slate-200">{{ $token }}</code>
                        <span class="text-slate-600"> – {{ $label }}</span>
                    </li>
                @endforeach
            </ul>
        @elseif($context === 'reminders')
            <ul class="mt-2 space-y-1">
                @foreach($reminders as $token => $label)
                    <li>
                        <code class="rounded bg-white px-1.5 py-0.5 text-xs font-semibold text-vw-deep ring-1 ring-slate-200">{{ $token }}</code>
                        <span class="text-slate-600"> – {{ $label }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</details>
