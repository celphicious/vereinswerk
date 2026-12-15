@props([
    'title',
    'tip' => null,
    'description' => null,
    'open' => true,
    'collapsible' => true,
])

@php
    $sectionId = 'section-'.\Illuminate\Support\Str::slug($title).'-'.uniqid();
@endphp

<section
    {{ $attributes->merge(['class' => 'vw-form-section']) }}
    @if($collapsible)
        x-data="{ open: {{ $open ? 'true' : 'false' }} }"
        :class="{ 'is-collapsed': !open }"
    @endif
>
    {{-- Header als Div (kein Button um Tip herum → kein nested button / kein open-Scope-Leak) --}}
    <div class="vw-form-section__header">
        <div class="min-w-0 flex-1 text-left">
            <div class="inline-flex items-center gap-2 text-base font-semibold text-vw-ink">
                <span>{{ $title }}</span>
                @if($tip)
                    <x-ui.tip :text="$tip" />
                @endif
            </div>
            @if($description)
                <p class="mt-1 text-sm font-normal text-slate-500">{{ $description }}</p>
            @endif
        </div>
        @if($collapsible)
            <button
                type="button"
                class="vw-form-section__toggle"
                @click="open = !open"
                :aria-expanded="open.toString()"
                aria-controls="{{ $sectionId }}"
                aria-label="Abschnitt ein- oder ausklappen"
            >
                <svg class="h-5 w-5 shrink-0 text-vw-deep transition-transform duration-200" :class="open ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="6 9 12 15 18 9"></polyline>
                </svg>
            </button>
        @endif
    </div>

    <div
        id="{{ $sectionId }}"
        class="vw-form-section__body"
        @if($collapsible)
            x-show="open"
            x-cloak
        @endif
    >
        {{ $slot }}
    </div>
</section>
