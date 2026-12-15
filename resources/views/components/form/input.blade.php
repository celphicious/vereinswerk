@props([
    'label' => null,
    'name',
    'type' => 'text',
    'tip' => null,
    'value' => null,
])

@php
    $id = $attributes->get('id', $name);
    $current = old($name, $value);
@endphp

<div class="mb-4">
    @if($label)
        <label for="{{ $id }}" class="vw-label inline-flex items-center gap-2">
            <span>{{ $label }}</span>
            @if($tip)
                <x-ui.tip :text="$tip" />
            @endif
        </label>
    @endif

    <input
        {{ $attributes->merge([
            'id' => $id,
            'type' => $type,
            'name' => $name,
            'value' => $current,
            'class' => 'vw-input'.($errors->has($name) ? ' border-red-300' : ''),
        ]) }}
    >

    @error($name)
        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
    @enderror
</div>
