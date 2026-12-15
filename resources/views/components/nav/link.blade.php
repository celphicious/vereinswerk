@props([
    'href',
    'icon' => null,
    'active' => false,
    'tip' => null,
])

<a
    href="{{ $href }}"
    {{ $attributes->class(['vw-nav-link', 'is-active' => $active]) }}
    @if($tip) title="{{ $tip }}" @endif
>
    @if($icon)
        <i data-lucide="{{ $icon }}" class="h-4 w-4 shrink-0 opacity-90"></i>
    @endif
    <span class="truncate">{{ $slot }}</span>
</a>
