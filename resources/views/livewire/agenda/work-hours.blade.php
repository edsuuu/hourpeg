<div class="mx-auto flex w-full max-w-5xl flex-col gap-6 px-4 py-6 lg:px-6">
    <x-button variant="link" :href="route('agenda.professionals')">Profissionais</x-button>

    <x-page-header :title="'Expediente de '.$professional->name">
        <p>Até dois períodos por dia, em múltiplos de 5 minutos. Dia em branco é dia sem atendimento.</p>
    </x-page-header>

    <form wire:submit="save" class="flex flex-col gap-4">
        <div class="list divide-y divide-line">
            @foreach ($weekdays as $weekday => $label)
                <div wire:key="weekday-{{ $weekday }}" role="group" aria-labelledby="weekday-{{ $weekday }}" class="grid gap-x-6 gap-y-3 p-4 md:grid-cols-2 lg:grid-cols-[7rem_1fr_1fr]">
                    <p id="weekday-{{ $weekday }}" class="font-display text-lg font-bold md:max-lg:col-span-2">{{ $label }}</p>

                    @foreach ([0 => '1º período', 1 => '2º período'] as $index => $period)
                        <div role="group" aria-label="{{ $period }}" class="flex min-w-0 flex-col gap-1">
                            <p class="text-ink-soft" aria-hidden="true">{{ $period }}</p>
                            <div class="grid grid-cols-2 items-start gap-3">
                                <x-field field="periods.{{ $weekday }}.{{ $index }}.starts" label="Início" type="time" step="300" />
                                <x-field field="periods.{{ $weekday }}.{{ $index }}.ends" label="Fim" type="time" step="300" />
                            </div>
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>

        @include('livewire.agenda.feedback')

        <x-button type="submit" class="self-start">Salvar expediente</x-button>
    </form>
</div>
