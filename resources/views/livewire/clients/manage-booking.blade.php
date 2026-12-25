<x-column wire:loading.delay.attr="aria-busy">
    <x-slot:top>
        <a href="{{ route('home-tenant') }}" class="inline-flex min-h-11 min-w-11 items-center font-display text-title font-bold wrap-anywhere hover:underline">{{ tenant('name') }}</a>
    </x-slot:top>

    <h1 class="font-display text-question font-bold">{{ $isActive ? 'Sua reserva' : 'Reserva cancelada' }}</h1>
    <x-ruler-piece :piece="$piece" :cancelled="! $isActive" :caption="$day" />

    @if ($notice !== '')
        <x-notice tone="ok">{{ $notice }}</x-notice>
    @endif
    @unless ($step === 'details' && $isOpen)
        @error('form')
            <x-notice>{{ $message }}</x-notice>
        @enderror
    @endunless
    @error('time')
        <x-notice>{{ $message }}</x-notice>
    @enderror

    @if ($step === 'details')
        <x-step wire:key="step-details-{{ $piece['starts'] }}-{{ $isOpen ? 'open' : 'closed' }}" title="Detalhes">
            @include('livewire.clients.details')

            @if ($isOpen)
                @unless ($canReschedule)
                    <x-notice tone="warn">{{ $professionalGone }}</x-notice>
                @endunless

                {{-- Junto dos botões: no topo, a falha ao cancelar fica fora da tela no celular baixo. --}}
                @error('form')
                    <x-notice>{{ $message }}</x-notice>
                @enderror

                <div class="flex flex-wrap gap-3">
                    @if ($canReschedule)
                        <x-button wire:click="startReschedule" class="grow">Remarcar</x-button>
                    @endif
                    <x-button variant="danger-outline" x-on:click="$refs.cancelDialog.showModal()" wire:loading.attr="data-loading" wire:target="cancel" class="grow">Cancelar reserva</x-button>
                </div>
                <p class="text-ink-soft">Dá para {{ $canReschedule ? 'remarcar ou cancelar' : 'cancelar' }} por aqui até {{ $cancelUntilHours }} h antes do horário.</p>

                <dialog x-ref="cancelDialog" data-block wire:ignore.self aria-labelledby="cancel-title"
                        class="w-[min(28rem,calc(100%-2rem))] rounded-field bg-surface p-6 text-ink open:animate-fit">
                    <h2 id="cancel-title" class="font-display text-title font-bold">Cancelar esta reserva?</h2>
                    <p class="mt-2">O horário das {{ $piece['starts'] }} volta a ficar livre para outra pessoa.</p>
                    <div class="mt-6 flex flex-row-reverse flex-wrap gap-3">
                        <x-button variant="danger" x-on:click="$refs.cancelDialog.close()" wire:click="cancel" wire:loading.attr="disabled" wire:target="cancel" class="grow">Sim, cancelar</x-button>
                        <x-button variant="secondary" x-on:click="$refs.cancelDialog.close()" class="grow">Manter reserva</x-button>
                    </div>
                </dialog>
            @elseif ($isActive)
                <x-notice tone="warn">O prazo para remarcar ou cancelar pelo link terminou. Fale com o negócio.</x-notice>
            @else
                <x-button :href="route('schedule')">Agendar outro horário</x-button>
            @endif
        </x-step>
    @else
        <x-button variant="link" wire:click="back">Voltar</x-button>

        @if ($step === 'day')
            <x-step wire:key="step-day" title="Que dia?">
                @include('livewire.clients.days')
            </x-step>
        @elseif ($step === 'time')
            <x-step wire:key="step-time" title="Que horas?">
                <p class="first-letter:uppercase">{{ $chosenDay }}</p>
                @include('livewire.clients.times')
            </x-step>
        @else
            <x-step wire:key="step-confirm" title="Trocar para este horário?">
                <x-ruler-piece :piece="$chosenPiece" :caption="$chosenDay" />
                <x-button wire:click="reschedule" wire:loading.attr="disabled" wire:target="reschedule">Confirmar remarcação</x-button>
            </x-step>
        @endif
    @endif
</x-column>
