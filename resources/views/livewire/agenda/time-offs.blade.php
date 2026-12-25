<div class="mx-auto flex w-full max-w-5xl flex-col gap-6 px-4 py-6 lg:px-6">
    <x-page-header title="Folgas" is-in-business>
        <p>Dias inteiros sem atendimento. As reservas já feitas no período não são canceladas.</p>
        <x-slot:actions>
            <x-button wire:click="openForm">Nova folga</x-button>
        </x-slot:actions>
    </x-page-header>

    @include('livewire.agenda.feedback')

    @if ($timeOffs->isEmpty())
        <x-empty title="Nenhuma folga marcada">
            <p>Feriado, férias ou um dia fora: marque aqui e esses dias saem da página pública.</p>
        </x-empty>
    @else
        <ul class="list divide-y divide-line">
            @foreach ($timeOffs as $timeOff)
                <li wire:key="time-off-{{ $timeOff->id }}" class="flex flex-col gap-3 p-4 md:flex-row md:items-start md:justify-between">
                    <div class="flex min-w-0 grow flex-col items-start gap-1 wrap-anywhere">
                        <p class="font-display text-lg font-bold">{{ $periods[$timeOff->id] }}</p>
                        <p>{{ $timeOff->professional?->name ?? 'Negócio todo' }}</p>
                        @if ($timeOff->reason)
                            <p class="text-ink-soft">{{ $timeOff->reason }}</p>
                        @endif

                        @if ($affected[$timeOff->id]->isNotEmpty())
                            <div class="flex flex-col gap-2 self-stretch rounded-field bg-warn-bg p-4">
                                <p class="font-semibold text-warn">Reservas no período, para remarcar ou cancelar:</p>
                                @include('livewire.agenda.booking-list', ['bookings' => $affected[$timeOff->id]])
                            </div>
                        @endif
                    </div>
                    <x-button variant="danger-outline" class="self-start" wire:click="delete({{ $timeOff->id }})" wire:confirm="Excluir esta folga?">Excluir folga</x-button>
                </li>
            @endforeach
        </ul>
    @endif

    <x-sheet show="$wire.formOpen" close="closeForm" title="Nova folga">
        <form wire:submit="save" class="flex flex-col gap-4">
            <x-field field="professionalId" label="De quem" as="select">
                <option value="">Negócio todo</option>
                @foreach ($professionals as $professional)
                    <option value="{{ $professional->id }}">{{ $professional->name }}</option>
                @endforeach
            </x-field>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field field="startsOn" label="Primeiro dia" type="date" required />
                <x-field field="endsOn" label="Último dia" type="date" required />
            </div>
            <x-field field="reason" label="Motivo (opcional)" maxlength="100" />

            @error('form')
                <x-notice>{{ $message }}</x-notice>
            @enderror

            <x-button type="submit">Salvar folga</x-button>
        </form>
    </x-sheet>
</div>
