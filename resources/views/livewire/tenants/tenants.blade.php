<div class="mx-auto flex w-full max-w-5xl flex-col gap-6 px-4 py-6 lg:px-6">
    <x-page-header title="Negócios">
        <p>Quem usa esta instalação.</p>
        <x-slot:actions>
            <div class="w-full sm:w-72">
                <x-field field="search" label="Buscar pelo nome" type="search" maxlength="60" wire:model.live.debounce.300ms="search" />
            </div>
        </x-slot:actions>
    </x-page-header>

    @if ($tenants->isEmpty())
        <x-empty title="Nenhum negócio encontrado">
            <p>Mude a busca para ver outros.</p>
        </x-empty>
    @else
        <div class="list">
            <table class="table-list">
                <thead>
                    <tr>
                        <th scope="col">Nome</th>
                        <th scope="col">Endereço</th>
                        <th scope="col">CPF ou CNPJ</th>
                        <th scope="col"><span class="sr-only">Usuários</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($tenants as $tenant)
                        <tr wire:key="tenant-{{ $tenant->id }}">
                            <td class="is-long font-semibold">{{ $tenant->name }}</td>
                            <td data-label="Endereço">{{ $tenant->domain?->domain }}.{{ config('app.base_domain') }}</td>
                            <td data-label="Documento" class="tabular-nums">{{ $tenant->documents ?: '-' }}</td>
                            <td><x-button variant="secondary" :href="url('usuarios?uuid='.$tenant->id)">Ver usuários</x-button></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $tenants->links('components.pagination') }}
    @endif
</div>
