<div class="flex flex-col gap-4">
    @if ($deleting)
        <h2 id="modal-title" class="font-display text-title font-bold wrap-anywhere">Apagar categoria</h2>
        <p>Os procedimentos de <strong class="wrap-anywhere">{{ $name }}</strong> ficam sem categoria.</p>

        @error('form')
            <x-notice>{{ $message }}</x-notice>
        @enderror

        <div class="flex flex-wrap gap-3">
            <x-button variant="danger" wire:click="deleteCategory" wire:loading.attr="disabled">Apagar</x-button>
            <x-button variant="secondary" wire:click="back">Voltar</x-button>
        </div>
    @else
        <h2 id="modal-title" class="font-display text-title font-bold wrap-anywhere">{{ is_null($categoryId) ? 'Criar categoria' : 'Editar categoria' }}</h2>

        <form wire:submit="save" class="flex flex-col gap-4">
            <x-field field="name" label="Nome" maxlength="60" required />

            @error('form')
                <x-notice>{{ $message }}</x-notice>
            @enderror

            <div class="flex flex-wrap gap-3">
                <x-button type="submit">Salvar</x-button>
                <x-button variant="secondary" wire:click="back">Voltar</x-button>
            </div>
        </form>
    @endif
</div>
