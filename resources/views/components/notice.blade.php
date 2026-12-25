@props(['tone' => 'danger'])

<div tabindex="-1" data-notice role="{{ $tone === 'danger' ? 'alert' : 'status' }}" {{ $attributes->class([
    'flex animate-fit items-start gap-3 rounded-field p-4 wrap-anywhere',
    'bg-ok-bg text-ok' => $tone === 'ok',
    'bg-warn-bg text-warn' => $tone === 'warn',
    'bg-danger-bg text-danger' => $tone === 'danger',
]) }}>
    @if ($tone === 'ok')
        <x-heroicon-s-check-circle class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
    @else
        <x-heroicon-s-exclamation-triangle class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
    @endif
    <div class="font-medium">{{ $slot }}</div>
</div>
