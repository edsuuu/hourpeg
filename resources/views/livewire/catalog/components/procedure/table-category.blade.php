<div class="flex flex-col gap-4">
    <h2 id="modal-title" class="font-display text-title font-bold wrap-anywhere">Categorias</h2>
    <x-button wire:click="create" class="self-start">Criar categoria</x-button>

    <x-field field="search" id="category-search" label="Buscar categoria" type="search" maxlength="60" wire:model.live.debounce.300ms="search" />

    <ul class="list divide-y divide-line">
        @forelse ($categories as $category)
            <li wire:key="category-{{ $category->id }}" class="flex flex-wrap items-center justify-between gap-3 p-4">
                <span class="min-w-0 font-semibold wrap-anywhere">
                    {{ $category->name }}
                    <span class="block text-sm font-normal text-ink-soft">Total de procedimentos: {{ $category->procedures_count }}</span>
                </span>
                <span class="flex gap-2">
                    <x-button variant="secondary" wire:click="edit({{ $category->id }})">Editar</x-button>
                    <x-button variant="danger-outline" wire:click="confirmDelete({{ $category->id }})">Apagar</x-button>
                </span>
            </li>
        @empty
            <li class="p-4 text-ink-soft">Nenhuma categoria encontrada.</li>
        @endforelse
    </ul>

    {{ $categories->links('components.pagination') }}
</div>
