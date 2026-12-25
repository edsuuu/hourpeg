<div class="mx-auto flex w-full max-w-5xl flex-col gap-6 px-4 py-6 lg:px-6">
    <x-page-header title="Bloqueios" is-in-business>
        <p>Um trecho do dia em que o profissional não atende.</p>
        <x-slot:actions>
            <x-button wire:click="openForm">Novo bloqueio</x-button>
        </x-slot:actions>
    </x-page-header>

    @include('livewire.agenda.feedback')

    @if ($blocks->isEmpty())
        <x-empty title="Nenhum bloqueio marcado">
            <p>Use para almoço fora do horário, consulta ou curso. O trecho fica fechado para reservas.</p>
        </x-empty>
    @else
        <ul class="list divide-y divide-line">
            @foreach ($blocks as $block)
                <li wire:key="block-{{ $block->id }}" class="flex flex-col gap-3 p-4 md:flex-row md:items-start md:justify-between">
                    <div class="flex min-w-0 grow flex-col items-start gap-1 wrap-anywhere">
                        <p class="font-display text-lg font-bold tabular-nums">
                            {{ $block->starts_at->setTimezone($timezone)->isoFormat('ddd, D MMM YYYY, HH:mm') }}
                            às {{ $block->ends_at->setTimezone($timezone)->format('H:i') }}
                        </p>
                        <p>{{ $block->professional->name }}</p>
                        @if ($block->note)
                            <p class="text-ink-soft">{{ $block->note }}</p>
                        @endif
                    </div>
                    <x-button variant="danger-outline" class="self-start" wire:click="remove('{{ $block->id }}')" wire:confirm="Remover este bloqueio?">Remover bloqueio</x-button>
                </li>
            @endforeach
        </ul>
    @endif

    <x-sheet show="$wire.formOpen" close="closeForm" title="Novo bloqueio">
        <form wire:submit="save" class="flex flex-col gap-4">
            <x-field field="professionalId" label="Profissional" as="select" required>
                <option value="">Escolha</option>
                @foreach ($professionals as $professional)
                    <option value="{{ $professional->id }}">{{ $professional->name }}</option>
                @endforeach
            </x-field>
            <x-field field="date" label="Dia" type="date" required />
            <div class="grid grid-cols-2 gap-4">
                <x-field field="starts" label="Início" type="time" step="300" required />
                <x-field field="ends" label="Fim" type="time" step="300" required />
            </div>
            <x-field field="note" label="Motivo (opcional)" maxlength="100" />

            @error('form')
                <x-notice>{{ $message }}</x-notice>
            @enderror

            <x-button type="submit">Bloquear</x-button>
        </form>
    </x-sheet>
</div>
