<div class="mx-auto flex w-full max-w-5xl flex-col gap-6 px-4 py-6 lg:px-6">
    <x-page-header title="Procedimentos" is-in-business>
        <p>O que o cliente escolhe na sua página.</p>
        <x-slot:actions>
            <x-button variant="secondary" wire:click="showCategories">Categorias</x-button>
            <x-button wire:click="create">Criar procedimento</x-button>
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

    @if ($procedures->isEmpty())
        @if ($search === '' && $filterByCategory === '')
            <x-empty title="Nenhum procedimento ainda">
                <p>Cadastre o primeiro serviço: nome, preço e quanto tempo ele leva.</p>
            </x-empty>
        @else
            <x-empty title="Nenhum procedimento encontrado">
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
                        <th scope="col">Duração</th>
                        <th scope="col">Categoria</th>
                        <th scope="col">Situação</th>
                        <th scope="col"><span class="sr-only">Ações</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($procedures as $procedure)
                        <tr wire:key="procedure-{{ $procedure->id }}">
                            <td class="is-long font-semibold">{{ $procedure->name }}</td>
                            <td data-label="Preço" class="tabular-nums">R$ {{ number_format((float) $procedure->price, 2, ',', '.') }}</td>
                            <td data-label="Duração">
                                <span>
                                    <span class="block tabular-nums">{{ $procedure->duration_minutes }} min</span>
                                    <span class="duration mt-1 block" style="--minutes: {{ $procedure->duration_minutes }}; width: min(6rem, calc(var(--minutes) * 0.05rem))" aria-hidden="true"></span>
                                </span>
                            </td>
                            <td data-label="Categoria" class="is-long">{{ $procedure->category?->name ?? 'Sem categoria' }}</td>
                            <td data-label="Situação">{{ $procedure->active ? 'Ativo' : 'Desativado' }}</td>
                            <td>
                                <span class="flex justify-end gap-2 max-lg:flex-wrap max-lg:justify-start max-lg:pt-2">
                                    <x-button variant="secondary" wire:click="edit({{ $procedure->id }})">Editar</x-button>
                                    <x-button variant="danger-outline" wire:click="confirmDelete({{ $procedure->id }})">Apagar</x-button>
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $procedures->links('components.pagination') }}
    @endif
</div>
