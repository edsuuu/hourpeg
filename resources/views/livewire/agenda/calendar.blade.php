<div class="flex min-h-0 flex-1 flex-col" wire:poll.30s>
    <div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-3 px-4 py-4 lg:px-6 lg:py-3">
        <div class="min-w-0">
            <h1 class="font-display text-title font-bold">Agenda</h1>
            <p aria-live="polite"><strong class="inline-block font-semibold first-letter:uppercase">{{ $period }}</strong> <span class="inline-block text-ink-soft">Fuso {{ $timezone }}</span></p>
        </div>

        <div class="flex flex-wrap items-end gap-3 max-sm:w-full">
            <div @class(['w-full sm:w-56', 'max-lg:hidden' => $board && $professionalId === ''])>
                <x-field field="professionalId" label="Profissional" as="select" wire:model.live="professionalId">
                    <option value="">Todos</option>
                    @foreach ($professionals as $professional)
                        <option value="{{ $professional->id }}">{{ $professional->name }}</option>
                    @endforeach
                </x-field>
            </div>
            <div role="group" aria-label="Período" class="flex rounded-field border border-ink-soft bg-surface p-0.5">
                @foreach (['dia' => 'Dia', 'semana' => 'Semana'] as $value => $label)
                    <button type="button" wire:click="$set('mode', '{{ $value }}')" aria-pressed="{{ $mode === $value ? 'true' : 'false' }}"
                            class="min-h-11 rounded-[10px] px-4 font-semibold hover:bg-tint aria-pressed:bg-ink aria-pressed:text-canvas">{{ $label }}</button>
                @endforeach
            </div>
            <div class="day-tools">
                <x-button variant="secondary" wire:click="previous" aria-label="Anterior">
                    <x-heroicon-s-chevron-left class="size-5" aria-hidden="true" />
                </x-button>
                <input type="date" wire:model.live="date" aria-label="Dia" class="min-h-12 min-w-32 flex-1 rounded-field border border-ink-soft bg-surface px-3 text-base">
                <x-button variant="secondary" wire:click="next" aria-label="Próximo">
                    <x-heroicon-s-chevron-right class="size-5" aria-hidden="true" />
                </x-button>
                <x-button variant="secondary" wire:click="today">Hoje</x-button>
            </div>
        </div>
    </div>

    @if ($professionals->isEmpty())
        <x-empty title="Nada marcado" class="px-4 lg:px-6">
            <p>A agenda é montada por profissional.</p>
            <x-button :href="route('agenda.professionals')">Cadastre um profissional</x-button>
        </x-empty>
    @else
        @if ($isEmpty)
            <p class="px-4 pb-3 font-semibold lg:px-6">Nada marcado neste período.</p>
        @endif

        @if ($board)
            <x-board :board="$board" wire:key="board-{{ $date }}-{{ $professionalId }}" />
        @endif

        @if (! empty($week))
            <div class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,18rem),1fr))] gap-x-6 gap-y-8 px-4 pb-6 lg:px-6">
                @foreach ($week as $column)
                    <section wire:key="week-{{ $column['id'] }}" class="flex min-w-0 flex-col gap-4">
                        <h2 class="border-b border-ink-soft pb-2 font-display text-lg font-bold wrap-anywhere">{{ $column['name'] }}</h2>
                        @forelse ($column['days'] as $label => $day)
                            <div class="flex flex-col gap-1">
                                <h3 class="font-semibold text-ink-soft first-letter:uppercase">{{ $label }} @if ($day['isDayOff'])<span class="board-day-off">Folga</span>@endif</h3>
                                @foreach ($day['entries'] as $entry)
                                    <x-board-entry wire:key="week-entry-{{ $entry['id'] }}" :entry="$entry" style="min-height: max(3rem, calc({{ $entry['minutes'] }} / 15 * 1rem))" />
                                @endforeach
                            </div>
                        @empty
                            <p class="text-ink-soft">Semana livre.</p>
                        @endforelse
                    </section>
                @endforeach
            </div>
        @endif
    @endif

    @include('livewire.agenda.booking-sheet')
</div>
