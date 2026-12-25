@props(['piece', 'caption' => null, 'cancelled' => false])

<div {{ $attributes->class('flex flex-col gap-2') }}>
    <p class="flex flex-wrap items-baseline gap-x-3">
        <span @class(['font-display text-hour font-bold tabular-nums', 'text-ink-soft line-through decoration-2' => $cancelled])>{{ $piece['starts'] }}</span>
        <span class="tabular-nums">até {{ $piece['ends'] }}</span>
    </p>
    @if ($caption)
        <p class="first-letter:uppercase">{{ $caption }}</p>
    @endif

    <div aria-hidden="true" style="--hours: {{ count($piece['hours']) }}">
        <div class="piece-scale">
            @unless ($cancelled)
                <span wire:key="piece-{{ $piece['starts'] }}" class="piece-block animate-fit" style="left: {{ $piece['offset'] }}%; width: {{ $piece['width'] }}%"></span>
            @endunless
        </div>
        <div class="grid pt-1 text-xs text-ink-soft tabular-nums" style="grid-template-columns: repeat(var(--hours), minmax(0, 1fr))">
            @foreach ($piece['hours'] as $hour)
                <span>{{ $hour }}</span>
            @endforeach
        </div>
    </div>
</div>
