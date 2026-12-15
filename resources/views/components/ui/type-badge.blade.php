@props(['code' => null, 'type' => null])
@php
    $t = $type ?? \App\MemberType::findByCode($code);
    $color = $t ? $t->badgeColor() : \App\MemberType::DEFAULT_COLOR;
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold']) }}
      style="background-color: {{ $color }}1f; color: {{ $color }}; box-shadow: inset 0 0 0 1px {{ $color }}55;"
      @if($t && $t->description) title="{{ $t->description }}" @endif>{{ $t ? $t->name : $code }}</span>
