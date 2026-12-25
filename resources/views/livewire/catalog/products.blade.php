<div class="mx-auto flex w-full max-w-5xl flex-col gap-6 px-4 py-6 lg:px-6">
    <x-page-header title="Produtos" is-in-business>
        <p>Controle do que você vende no balcão. Não entra na reserva.</p>
        <x-slot:actions>
            <x-button variant="secondary" wire:click="showCategories">Categorias</x-button>
            <x-button wire:click="create">Criar produto</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="flex flex-wrap items-end gap-3">
        <div class="w-full sm:w-72">
            <x-field field="search" label="Buscar por nome ou categoria" type="search" maxlength="60" wire:model.live.debounce.300ms="search" />
        </div>
        <div class="w-full sm:w-64">
            <x-field field="filterByCategory" label="Categoria" as="select" wire:model.live="filterByCategory">
                <option value="">Todas as categorias</option>
                @foreach ($categories as $id => $category)
                    <option value="{{ $id }}">{{ $category }}</option>
                @endforeach
            </x-field>
        </div>
        <x-button variant="secondary" wire:click="clearFilters">Limpar filtros</x-button>
    </div>

    @if ($products->isEmpty())
        @if ($search === '' && $filterByCategory === '')
            <x-empty title="Nenhum produto ainda">
                <p>Cadastre o que você vende para acompanhar preço e estoque.</p>
            </x-empty>
        @else
            <x-empty title="Nenhum produto encontrado">
                <p>Mude a busca ou limpe os filtros.</p>
            </x-empty>
        @endif
    @else
        <div class="list">
            <table class="table-list">
                <thead>
                    <tr>
                        <th scope="col">Nome</th>
                        <th scope="col">Preço</th>
                        <th scope="col">Quantidade</th>
                        <th scope="col">Categoria</th>
                        <th scope="col"><span class="sr-only">Ações</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($products as $product)
                        <tr wire:key="product-{{ $product->id }}">
                            <td class="is-long font-semibold">{{ $product->name }}</td>
                            <td data-label="Preço" class="tabular-nums">R$ {{ number_format((float) $product->price, 2, ',', '.') }}</td>
                            <td data-label="Quantidade" class="tabular-nums">{{ $product->quantity }}</td>
                            <td data-label="Categoria" class="is-long">{{ $product->category?->name ?? 'Sem categoria' }}</td>
                            <td>
                                <span class="flex justify-end gap-2 max-lg:flex-wrap max-lg:justify-start max-lg:pt-2">
                                    <x-button variant="secondary" wire:click="edit({{ $product->id }})">Editar</x-button>
                                    <x-button variant="danger-outline" wire:click="confirmDelete({{ $product->id }})">Apagar</x-button>
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $products->links('components.pagination') }}
    @endif
</div>
