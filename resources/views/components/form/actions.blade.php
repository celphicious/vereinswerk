@props([
    'sticky' => true,
])

<div {{ $attributes->merge(['class' => 'vw-form-actions'.($sticky ? ' vw-form-actions--sticky' : '')]) }}>
    {{ $slot }}
</div>
