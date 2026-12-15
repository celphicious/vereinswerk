@props([
    'title',
    'tip' => null,
    'description' => null,
    'actionHref' => null,
    'actionLabel' => null,
    'actionTip' => null,
])

<section {{ $attributes->merge(['class' => 'vw-panel']) }}>
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-t-[1.1rem] border-b border-vw-line px-5 py-4">
        <div class="min-w-0">
            <h2 class="inline-flex items-center gap-2 text-base font-semibold text-vw-ink">
                <span>{{ $title }}</span>
                @if($tip)
                    <x-ui.tip :text="$tip" />
                @endif
            </h2>
            @if($description)
                <p class="mt-1 text-sm text-slate-500">{{ $description }}</p>
            @endif
        </div>

        @if($actionHref && $actionLabel)
            <a
                href="{{ $actionHref }}"
                class="vw-btn vw-btn-primary !py-2 !text-sm"
                @if($actionTip) title="{{ $actionTip }}" @endif
            >
                <i data-lucide="plus" class="h-4 w-4"></i>
                {{ $actionLabel }}
            </a>
        @elseif(isset($actions))
            <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
        @endif
    </div>

    <div class="vw-table-wrap rounded-b-[1.1rem] px-3 py-3 sm:px-4 sm:py-4">
        {{ $slot }}
    </div>
</section>
