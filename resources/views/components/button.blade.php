@props(['variant' => 'primary', 'href' => null])

<{{ $href ? 'a' : 'button' }}
    @if ($href) href="{{ $href }}" @endif
    {{ $attributes->merge($href ? [] : ['type' => 'button'])->class([
        'inline-flex min-h-12 items-center justify-center gap-2 rounded-field px-4 text-base font-semibold whitespace-nowrap max-[374px]:whitespace-normal transition-colors disabled:opacity-60 data-loading:opacity-60',
        'bg-accent text-on-accent hover:bg-[color-mix(in_srgb,var(--color-accent)_82%,var(--color-ink))]' => $variant === 'primary',
        'border border-ink-soft bg-surface text-ink hover:border-accent hover:bg-tint' => $variant === 'secondary',
        'bg-danger text-on-danger hover:bg-[color-mix(in_srgb,var(--color-danger)_82%,var(--color-ink))]' => $variant === 'danger',
        'border border-danger bg-surface text-danger hover:bg-danger-bg' => $variant === 'danger-outline',
        '-ml-2 min-h-11! self-start px-2! text-accent underline underline-offset-4 hover:text-ink' => $variant === 'link',
    ]) }}>
    {{ $slot }}
</{{ $href ? 'a' : 'button' }}>
