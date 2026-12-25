@if ($paginator->hasPages())
    <nav aria-label="Páginas" class="flex items-center justify-between gap-3">
        <x-button variant="secondary" wire:click="previousPage" :disabled="$paginator->onFirstPage()">Anterior</x-button>
        <p class="text-center text-sm text-ink-soft tabular-nums">Página {{ $paginator->currentPage() }} de {{ $paginator->lastPage() }}</p>
        <x-button variant="secondary" wire:click="nextPage" :disabled="! $paginator->hasMorePages()">Próxima</x-button>
    </nav>
@endif
