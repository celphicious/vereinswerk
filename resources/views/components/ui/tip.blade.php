@props([
    'text',
    'label' => 'Hinweis',
])

{{-- tipOpen (nicht open): vermeidet Konflikt mit Section-x-data="{ open: … }" --}}
{{-- Tooltip per Teleport an body: overflow:hidden auf Panels clippt sonst --}}
<span
    {{ $attributes->merge(['class' => 'relative inline-flex align-middle']) }}
    x-data="vwTip"
    @mouseenter="open()"
    @mouseleave="close()"
    @focusin="open()"
    @focusout="close()"
>
    <span
        x-ref="trigger"
        role="button"
        tabindex="0"
        class="vw-tip"
        :aria-expanded="tipOpen.toString()"
        aria-label="{{ $label }}"
        title="{{ $text }}"
        @click.prevent.stop="toggle()"
        @keydown.enter.prevent.stop="toggle()"
        @keydown.space.prevent.stop="toggle()"
    >?</span>
    <template x-teleport="body">
        <span
            x-ref="tip"
            x-cloak
            x-show="tipOpen"
            x-transition.opacity.duration.150ms
            :style="style"
            class="pointer-events-none fixed z-[1100] w-56 rounded-xl border border-vw-line bg-white px-3 py-2 text-left text-xs font-medium leading-relaxed text-slate-600 shadow-lg"
            role="tooltip"
        >
            {{ $text }}
        </span>
    </template>
</span>
