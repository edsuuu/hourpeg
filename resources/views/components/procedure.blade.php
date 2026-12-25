@props(['procedure'])

<span class="flex items-baseline justify-between gap-4">
    <span class="min-w-0 font-display text-lg font-bold wrap-anywhere">{{ $procedure['name'] }}</span>
    <span class="shrink-0 font-semibold tabular-nums">{{ $procedure['price'] }}</span>
</span>
@if ($procedure['description'])
    <span class="text-ink-soft wrap-anywhere">{{ $procedure['description'] }}</span>
@endif
<span class="mt-1 flex items-start gap-3">
    <span class="grow">
        <span class="duration block" style="width: {{ $procedure['share'] }}%; --minutes: {{ $procedure['minutes'] }}"></span>
    </span>
    <span class="-mt-1.5 shrink-0 text-sm text-ink-soft tabular-nums">{{ $procedure['minutes'] }} min</span>
</span>
