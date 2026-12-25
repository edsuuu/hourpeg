@props(['title'])

<x-column>
    <x-slot:top>
        <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center font-display text-title font-bold wrap-anywhere">{{ config('app.name') }}</a>
    </x-slot:top>

    <div>
        <h1 class="font-display text-question font-bold wrap-anywhere">{{ $title }}</h1>
        <div class="mt-1 text-ink-soft">{{ $lead }}</div>
    </div>

    {{ $slot }}
</x-column>
