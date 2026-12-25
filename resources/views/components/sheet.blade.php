@props(['show', 'close', 'title' => null, 'titleId' => 'sheet-title'])

<dialog
    x-data
    x-effect="{{ $show }} ? ($el.open || $el.showModal()) : ($el.open && $el.close())"
    x-on:cancel.prevent="$wire.{{ $close }}()"
    x-on:close="{{ $show }} && $wire.{{ $close }}()"
    wire:ignore.self
    aria-labelledby="{{ $titleId }}"
    {{ $attributes->class('sheet open:flex open:flex-col open:gap-4') }}>
    <div class="flex items-center justify-between gap-4">
        @if ($title)
            <h2 id="{{ $titleId }}" tabindex="-1" autofocus class="min-w-0 font-display text-title font-bold wrap-anywhere">{{ $title }}</h2>
        @endif
        <p role="status" data-status wire:ignore class="ml-auto"></p>
        <button type="button" wire:click="{{ $close }}" aria-label="Fechar" class="flex size-11 shrink-0 items-center justify-center rounded-field hover:bg-tint">
            <x-heroicon-o-x-mark class="size-6" aria-hidden="true" />
        </button>
    </div>
    {{ $slot }}
</dialog>
