@props(['title', 'isInBusiness' => false])

<div {{ $attributes->class('flex flex-wrap items-end justify-between gap-x-6 gap-y-4') }}>
    <div class="min-w-0">
        @if ($isInBusiness)
            <x-button variant="link" :href="route('business')" wire:navigate>Negócio</x-button>
        @endif
        <h1 class="font-display text-title font-bold wrap-anywhere">{{ $title }}</h1>
        <div class="mt-1 max-w-prose text-ink-soft">{{ $slot }}</div>
    </div>
    @isset($actions)
        <div class="flex flex-wrap items-end gap-3">{{ $actions }}</div>
    @endisset
</div>
