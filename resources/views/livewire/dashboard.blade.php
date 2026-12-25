<div class="flex min-h-0 flex-1 flex-col" wire:poll.30s>
    <div class="flex flex-wrap items-end justify-between gap-x-8 gap-y-3 px-4 py-4 lg:px-6 lg:py-3">
        <div>
            <h1 class="font-display text-title font-bold">Hoje</h1>
            <p class="first-letter:uppercase">{{ $today }}</p>
        </div>

        <dl class="grid grid-cols-[repeat(2,auto)] gap-x-6 gap-y-1 text-ink-soft sm:flex sm:flex-wrap">
            @foreach ($counts as $label => $count)
                <div class="flex gap-1.5">
                    <dt>{{ $label }}</dt>
                    <dd class="font-bold text-ink tabular-nums">{{ $count }}</dd>
                </div>
            @endforeach
        </dl>

        <div class="day-tools">
            <x-button variant="secondary" :href="route('agenda.calendar', ['dia' => $yesterday])">Ontem</x-button>
            <x-button variant="secondary" :href="route('agenda.calendar', ['dia' => $tomorrow])">Amanhã</x-button>
        </div>
    </div>

    @if (is_null($board))
        <x-empty title="Falta quem atende" class="px-4 lg:px-6">
            <p>A agenda tem uma coluna por profissional. Se você atende sozinho, cadastre você.</p>
            <x-button :href="route('agenda.professionals')">Cadastre um profissional</x-button>
        </x-empty>
    @else
        @if ($isEmpty)
            <div class="flex flex-wrap items-center gap-x-4 px-4 pb-3 lg:px-6">
                <p class="font-semibold">Nenhuma reserva para hoje.</p>
                <x-button variant="link" class="ml-0!" :href="url('/')">Ver a página que você manda para o cliente</x-button>
            </div>
        @endif
        <x-board :board="$board" />
    @endif

    @include('livewire.agenda.booking-sheet')
</div>
