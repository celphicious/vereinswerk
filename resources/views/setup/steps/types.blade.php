@extends('layouts.setup')
@section('title', 'Mitgliedsarten')
@section('content')
<form method="POST" action="{{ route('setup.save', 'types') }}" x-data="{ selected: @js(old('preset', $selected)) }">
    @csrf
    <div class="mb-4">
        <h1 class="text-xl font-semibold text-vw-ink">Mitgliedsarten</h1>
        <p class="mt-1 text-sm text-slate-500">
            Wähle die Vorlage, die deinem Verein am nächsten kommt. Die Beiträge sind Beispielwerte.
            Alles lässt sich später unter „Mitgliedsarten“ ändern, ergänzen oder löschen.
        </p>
    </div>

    <div class="grid gap-4 md:grid-cols-2">
        @foreach($presets as $key => $preset)
            <label class="vw-panel block cursor-pointer p-5 transition" :class="selected === @js($key) ? 'ring-2 ring-vw-deep' : 'hover:border-vw-deep'">
                <input type="radio" name="preset" value="{{ $key }}" x-model="selected" class="sr-only">
                <div class="flex items-start justify-between gap-3">
                    <h2 class="text-base font-semibold text-vw-ink">{{ $preset['name'] }}</h2>
                    <span x-show="selected === @js($key)" x-cloak class="rounded-full bg-vw-deep px-2 py-0.5 text-xs font-semibold text-white">Gewählt</span>
                </div>
                <p class="mt-1 text-sm text-slate-500">{{ $preset['description'] }}</p>
                <ul class="mt-3 space-y-1.5">
                    @foreach($preset['types'] as $type)
                        <li class="flex items-center justify-between gap-3 text-sm">
                            <span class="flex min-w-0 items-center gap-2">
                                <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background: {{ $type['color'] ?? '#64748b' }}"></span>
                                <span class="truncate text-slate-700">{{ $type['name'] }}</span>
                            </span>
                            <span class="shrink-0 tabular-nums text-slate-500">
                                @if(($type['annual_fee'] ?? 0) > 0){{ number_format($type['annual_fee'], 2, ',', '.') }} € / Jahr @else beitragsfrei @endif
                            </span>
                        </li>
                    @endforeach
                </ul>
            </label>
        @endforeach
    </div>
    @error('preset')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror

    <div class="vw-panel mt-5 p-5"><x-setup.nav /></div>
</form>
@endsection
