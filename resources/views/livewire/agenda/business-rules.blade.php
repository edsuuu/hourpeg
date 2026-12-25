<div class="mx-auto flex w-full max-w-5xl flex-col gap-6 px-4 py-6 lg:px-6">
    <x-page-header title="Regras de agendamento" is-in-business>
        <p>Valem para a sua página pública.</p>
    </x-page-header>

    <form wire:submit="save" class="flex max-w-xl flex-col gap-5">
        <x-field field="timezone" label="Fuso do negócio" as="select" hint="Mudar o fuso não move as reservas já feitas.">
            @foreach ($timezones as $option)
                <option value="{{ $option }}">{{ $option }}</option>
            @endforeach
        </x-field>
        <x-field field="slotInterval" label="Oferecer horários a cada" as="select">
            @foreach ($slotIntervals as $option)
                <option value="{{ $option }}">{{ $option }} minutos</option>
            @endforeach
        </x-field>
        <x-field field="minNoticeMinutes" label="Antecedência mínima, em minutos" type="number" min="0" max="10080" required />
        <x-field field="maxAdvanceDays" label="Agenda aberta por quantos dias" type="number" min="1" max="365" required />
        <x-field field="cancelUntilHours" label="Cliente cancela ou remarca até quantas horas antes" type="number" min="0" max="168" required />

        @include('livewire.agenda.feedback')

        <x-button type="submit" class="self-start">Salvar regras</x-button>
    </form>
</div>
