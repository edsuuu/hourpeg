@props(['title'])

<div {{ $attributes->class('flex flex-col items-start gap-3 py-6') }}>
    <span class="hatch h-12 w-full max-w-md rounded-field" aria-hidden="true"></span>
    <p class="font-display text-title font-bold">{{ $title }}</p>
    <div class="flex max-w-prose flex-col items-start gap-3 text-ink-soft">{{ $slot }}</div>
</div>
