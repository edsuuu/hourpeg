<div class="flex flex-col gap-4">
    @if ($deleting)
        <h2 id="modal-title" class="font-display text-title font-bold wrap-anywhere">Apagar produto</h2>
        <p>Apagar <strong class="wrap-anywhere">{{ $name }}</strong>? Não dá para desfazer.</p>

        @error('form')
            <x-notice>{{ $message }}</x-notice>
        @enderror

        <div class="flex flex-wrap gap-3">
            <x-button variant="danger" wire:click="deleteProduct" wire:loading.attr="disabled">Apagar</x-button>
            <x-button variant="secondary" wire:click="cancel">Voltar</x-button>
        </div>
    @else
        <h2 id="modal-title" class="font-display text-title font-bold wrap-anywhere">{{ is_null($productId) ? 'Criar produto' : 'Editar produto' }}</h2>

        <form wire:submit="save" class="flex flex-col gap-4">
            <x-field field="name" label="Nome" maxlength="60" required />
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field field="price" label="Preço (R$)" type="number" min="0" step="0.01" inputmode="decimal" required />
                <x-field field="quantity" label="Quantidade" type="number" min="0" step="1" required />
            </div>
            <x-field field="categoryId" label="Categoria" as="select">
                <option value="">Sem categoria</option>
                @foreach ($categories as $id => $category)
                    <option value="{{ $id }}">{{ $category }}</option>
                @endforeach
            </x-field>

            @error('form')
                <x-notice>{{ $message }}</x-notice>
            @enderror

            <x-button type="submit">Salvar</x-button>
        </form>
    @endif
</div>
