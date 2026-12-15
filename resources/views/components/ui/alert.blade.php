@props([
    'type' => 'success',
])

@php
    $toastClass = match ($type) {
        'error', 'danger' => 'vw-toast vw-toast-error',
        'warning' => 'vw-toast vw-toast-warning',
        default => 'vw-toast vw-toast-success',
    };
@endphp

<div
    {{ $attributes->merge(['class' => $toastClass]) }}
    x-data="flashToast()"
    x-show="show"
    x-transition.opacity.duration.200ms
    role="alert"
>
    <div class="flex items-start justify-between gap-3">
        <div class="text-sm leading-relaxed text-slate-700">
            {{ $slot }}
        </div>
        <button type="button" class="text-slate-400 hover:text-vw-ink" @click="show = false" aria-label="Schließen">
            <i data-lucide="x" class="h-4 w-4"></i>
        </button>
    </div>
</div>
