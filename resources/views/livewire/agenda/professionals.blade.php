<div class="mx-auto flex w-full max-w-5xl flex-col gap-6 px-4 py-6 lg:px-6">
    <x-page-header title="Profissionais" is-in-business>
        <p>Quem atende e o que cada um faz.</p>
        <x-slot:actions>
            <x-button wire:click="create">Novo profissional</x-button>
        </x-slot:actions>
    </x-page-header>

    @include('livewire.agenda.feedback')

    @if ($professionals->isEmpty())
        <x-empty title="Nenhum profissional cadastrado">
            <p>Sem profissional a página pública não oferece horário. Se você atende sozinho, cadastre você.</p>
        </x-empty>
    @else
        <ul class="list divide-y divide-line">
            @foreach ($professionals as $professional)
                <li wire:key="professional-{{ $professional->id }}" class="flex flex-col gap-3 p-4">
                    <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                        <div class="min-w-0 wrap-anywhere">
                            <p class="font-display text-lg font-bold">
                                {{ $professional->name }}{{ $professional->active ? '' : ' (desativado)' }}
                            </p>
                            <p class="text-ink-soft">
                                {{ $professional->procedures->isEmpty() ? 'Ainda não faz nenhum procedimento.' : $professional->procedures->take(3)->pluck('name')->join(', ') }}
                                @if ($professional->procedures->count() > 3)
                                    <span class="font-semibold">e mais {{ $professional->procedures->count() - 3 }}</span>
                                @endif
                            </p>
                        </div>

                        <div class="flex shrink-0 flex-wrap gap-2">
                            <x-button variant="secondary" wire:click="edit({{ $professional->id }})">Editar</x-button>
                            <x-button variant="secondary" :href="route('agenda.work-hours', ['professional' => $professional->id])">Expediente</x-button>
                            @if ($professional->active)
                                <x-button variant="danger-outline" wire:click="deactivate({{ $professional->id }})"
                                          wire:confirm="Desativar este profissional? As reservas já feitas continuam valendo.">Desativar</x-button>
                            @else
                                <x-button variant="secondary" wire:click="activate({{ $professional->id }})">Reativar</x-button>
                            @endif
                        </div>
                    </div>

                    @if ($upcomingByProfessional->has($professional->id))
                        <div class="flex flex-col gap-2 rounded-field bg-warn-bg p-4">
                            <p class="font-semibold text-warn">Reservas futuras que continuam valendo:</p>
                            @include('livewire.agenda.booking-list', ['bookings' => $upcomingByProfessional->get($professional->id)])
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif

    <x-sheet show="$wire.formOpen" close="cancel" :title="is_null($editingId) ? 'Novo profissional' : 'Editar profissional'">
        <form wire:submit="save" class="flex flex-col gap-4">
            <x-field field="name" label="Nome" maxlength="80" required />
            <x-field field="email" label="E-mail (opcional)" type="email" maxlength="100" />

            <fieldset class="flex flex-col">
                <legend class="font-medium">O que faz</legend>
                @forelse ($procedures as $procedure)
                    <label wire:key="option-{{ $procedure->id }}" class="flex min-h-11 items-center gap-3 wrap-anywhere">
                        <input type="checkbox" wire:model="procedureIds" value="{{ $procedure->id }}" class="size-5 shrink-0 accent-accent">
                        {{ $procedure->name }}{{ $procedure->active ? '' : ' (desativado)' }}
                    </label>
                @empty
                    <p class="text-ink-soft">Nenhum procedimento cadastrado ainda. Cadastre em Procedimentos.</p>
                @endforelse
                @error('procedureIds.*')
                    <p tabindex="-1" data-notice role="alert" class="text-sm text-danger">{{ $message }}</p>
                @enderror
            </fieldset>

            @error('form')
                <x-notice>{{ $message }}</x-notice>
            @enderror

            <div class="flex flex-wrap gap-3">
                <x-button type="submit">Salvar</x-button>
                <x-button variant="secondary" wire:click="cancel">Cancelar</x-button>
            </div>
        </form>
    </x-sheet>
</div>
