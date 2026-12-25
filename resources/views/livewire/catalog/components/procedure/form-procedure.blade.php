<div class="flex flex-col gap-4">
    @if ($deleting)
        <h2 id="modal-title" class="font-display text-title font-bold wrap-anywhere">Apagar procedimento</h2>

        @error('form')
            <x-notice>{{ $message }}</x-notice>
        @enderror

        @if ($hasBookings)
            <x-notice tone="warn"><strong class="wrap-anywhere">{{ $name }}</strong> tem reservas e não pode ser apagado. Desative para parar de oferecer: as reservas feitas continuam valendo.</x-notice>

            <div class="flex flex-wrap gap-3">
                <x-button wire:click="deactivate" wire:loading.attr="disabled">Desativar</x-button>
                <x-button variant="secondary" wire:click="cancel">Voltar</x-button>
            </div>
        @else
            <p>Apagar <strong class="wrap-anywhere">{{ $name }}</strong>? Não dá para desfazer.</p>

            <div class="flex flex-wrap gap-3">
                <x-button variant="danger" wire:click="deleteProcedure" wire:loading.attr="disabled">Apagar</x-button>
                <x-button variant="secondary" wire:click="cancel">Voltar</x-button>
            </div>
        @endif
    @else
        <h2 id="modal-title" class="font-display text-title font-bold wrap-anywhere">{{ is_null($procedureId) ? 'Criar procedimento' : 'Editar procedimento' }}</h2>

        <form wire:submit="save" class="flex flex-col gap-4">
            <x-field field="name" label="Nome" maxlength="60" required />
            <x-field field="description" label="Descrição (opcional)" as="textarea" rows="3" maxlength="500" />
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field field="price" label="Preço (R$)" type="number" min="0" step="0.01" inputmode="decimal" required />
                <x-field field="durationMinutes" label="Duração em minutos" hint="De 5 em 5." type="number" min="5" max="480" step="5" required />
            </div>
            <x-field field="categoryId" label="Categoria" as="select">
                <option value="">Sem categoria</option>
                @foreach ($categories as $id => $category)
                    <option value="{{ $id }}">{{ $category }}</option>
                @endforeach
            </x-field>

            <label class="flex min-h-11 items-center gap-3">
                <input type="checkbox" wire:model="active" class="size-5 shrink-0 accent-accent">
                Oferecer na página de agendamento
            </label>

            @error('form')
                <x-notice>{{ $message }}</x-notice>
            @enderror

            <x-button type="submit">Salvar</x-button>
        </form>
    @endif
</div>
