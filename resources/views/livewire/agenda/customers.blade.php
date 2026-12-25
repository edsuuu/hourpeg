<div class="mx-auto flex w-full max-w-5xl flex-col gap-6 px-4 py-6 lg:px-6">
    <x-page-header title="Clientes">
        <p>Quem já reservou com você.</p>
        <x-slot:actions>
            <div class="w-full sm:w-80">
                <x-field field="search" label="Buscar por nome, e-mail ou telefone" type="search" wire:model.live.debounce.300ms="search" />
            </div>
        </x-slot:actions>
    </x-page-header>

    @include('livewire.agenda.feedback')

    @if ($customers->isEmpty())
        @if ($search === '')
            <x-empty title="Nenhum cliente ainda">
                <p>A ficha é criada na primeira reserva de cada e-mail.</p>
                <x-button variant="secondary" :href="url('/')">Ver a página pública</x-button>
            </x-empty>
        @else
            <x-empty title="Nenhum cliente encontrado">
                <p>Confira a busca ou apague o texto para ver todos.</p>
            </x-empty>
        @endif
    @else
        <div class="list">
            <table class="table-list">
                <thead>
                    <tr>
                        <th scope="col">Nome</th>
                        <th scope="col">Telefone</th>
                        <th scope="col">E-mail</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($customers as $customer)
                        <tr wire:key="customer-{{ $customer->id }}">
                            <td class="is-long">
                                <button type="button" wire:click="open({{ $customer->id }})" class="min-h-11 min-w-11 text-left font-semibold text-accent underline">{{ $customer->name }}</button>
                            </td>
                            <td data-label="Telefone">{{ $customer->phone }}</td>
                            <td data-label="E-mail">{{ $customer->email }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $customers->links('components.pagination') }}
    @endif

    <x-sheet show="$wire.formOpen" close="close" title="Cliente">
        @if ($selected)
            <form wire:submit="save" class="flex flex-col gap-4">
                <p class="text-ink-soft wrap-anywhere">E-mail: {{ $selected->email }}</p>
                <x-field field="name" label="Nome" maxlength="80" required />
                <x-field field="phone" label="Telefone" type="tel" maxlength="20" required />

                @error('form')
                    <x-notice>{{ $message }}</x-notice>
                @enderror

                <div class="flex flex-wrap gap-3">
                    <x-button type="submit">Salvar</x-button>
                    <x-button variant="danger-outline" wire:click="delete" wire:loading.attr="disabled" wire:target="delete"
                              wire:confirm="Excluir o cliente? O nome, o telefone e o e-mail também saem das reservas antigas. Não dá para desfazer.">Excluir cliente</x-button>
                </div>
            </form>

            <section aria-labelledby="history-title" class="flex flex-col gap-3">
                <h3 id="history-title" class="font-display text-lg font-bold">Histórico</h3>
                <ul class="list divide-y divide-line">
                    @forelse ($history as $booking)
                        <li wire:key="booking-{{ $booking->id }}">
                            <a href="{{ route('agenda.booking', $booking) }}" class="choice block p-4 wrap-anywhere -outline-offset-3">
                                <span @class(['font-semibold tabular-nums', 'line-through' => $booking->status === $cancelled])>{{ $booking->starts_at->setTimezone($timezone)->isoFormat('ddd, D MMM YYYY, HH:mm') }}</span>
                                <span class="block">{{ $booking->procedure_name }} com {{ $booking->professional->name }}@if ($booking->status === $cancelled), cancelada @endif</span>
                                <span class="block text-ink-soft">{{ $booking->customerLabel() }}, {{ $booking->customer_phone }}</span>
                            </a>
                        </li>
                    @empty
                        <li class="p-4">Nenhuma reserva.</li>
                    @endforelse
                </ul>
            </section>
        @endif
    </x-sheet>
</div>
