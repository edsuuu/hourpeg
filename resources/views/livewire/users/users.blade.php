<div class="mx-auto flex w-full max-w-5xl flex-col gap-6 px-4 py-6 lg:px-6">
    <x-page-header title="Usuários" :is-in-business="! is_null(tenant())">
        <p>Quem pode entrar no painel.</p>
        <x-slot:actions>
            <div class="w-full sm:w-72">
                <x-field field="search" label="Buscar por nome ou e-mail" type="search" maxlength="100" wire:model.live.debounce.300ms="search" />
            </div>
        </x-slot:actions>
    </x-page-header>

    @if ($users->isEmpty())
        <x-empty title="Nenhum usuário encontrado">
            <p>Mude a busca para ver outras contas.</p>
        </x-empty>
    @else
        <div class="list">
            <table class="table-list">
                <thead>
                    <tr>
                        <th scope="col">Nome</th>
                        <th scope="col">E-mail</th>
                        <th scope="col">Celular</th>
                        <th scope="col">Negócio</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr wire:key="user-{{ $user->id }}">
                            <td class="is-long font-semibold">{{ $user->name }}</td>
                            <td data-label="E-mail">{{ $user->email }}</td>
                            <td data-label="Celular" class="tabular-nums">{{ $user->cellphone ?: '-' }}</td>
                            <td data-label="Negócio" class="is-long">{{ $user->tenant?->name ?? 'Administração' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $users->links('components.pagination') }}
    @endif
</div>
