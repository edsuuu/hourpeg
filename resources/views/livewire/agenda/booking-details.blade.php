<div @class(['flex flex-col gap-5', 'mx-auto w-full max-w-xl px-4 py-6' => ! $inSheet])>
    @if (! $inSheet)
        <x-button variant="link" :href="route('agenda.calendar', ['dia' => $startsOn])">Voltar para a agenda</x-button>
    @endif

    @if (! $inSheet)
        <h1 class="font-display text-title font-bold">{{ $isActive ? 'Reserva' : 'Reserva cancelada' }}</h1>
    @endif
    <x-ruler-piece :piece="$piece" :cancelled="! $isActive" :caption="$day" />

    @include('livewire.agenda.feedback')
    @error('time')
        <x-notice>{{ $message }}</x-notice>
    @enderror

    @include('livewire.clients.details')

    @if (! $rescheduling || ! $canReschedule)
        @if ($isActive)
            @unless ($canReschedule)
                <x-notice tone="warn">Este profissional não está mais atendendo, então não há outro horário. Cancele a reserva ou reative o profissional.</x-notice>
            @endunless

            <div data-block class="flex flex-wrap gap-3">
                @if ($canReschedule)
                    <x-button wire:click="startReschedule" class="grow">Remarcar</x-button>
                @endif
                <x-button variant="danger-outline" wire:click="cancel" wire:confirm="Cancelar esta reserva? O cliente é avisado por e-mail."
                          wire:loading.attr="disabled" wire:target="cancel" class="grow">Cancelar reserva</x-button>
            </div>
        @endif
    @else
        <x-button variant="link" wire:click="stopReschedule">Manter o horário atual</x-button>

        <x-field field="date" label="Novo dia" type="date" wire:model.live="date" min="{{ $firstDay }}" max="{{ $lastDay }}" />

        @if ($date)
            <div role="group" aria-label="Horários livres" data-block class="grid grid-cols-3 gap-2">
                @forelse ($times as $value)
                    <button type="button" wire:key="time-{{ $value }}" wire:click="$set('time', '{{ $value }}')"
                            aria-pressed="{{ $time === $value ? 'true' : 'false' }}" class="slot slot-free">{{ $value }}</button>
                @empty
                    <x-notice tone="warn" class="col-span-full">Nenhum horário livre neste dia. Escolha outro.</x-notice>
                @endforelse
            </div>
        @endif

        @if ($time)
            <x-button wire:click="reschedule" wire:loading.attr="disabled" wire:target="reschedule">Confirmar remarcação para as {{ $time }}</x-button>
        @endif
    @endif
</div>
