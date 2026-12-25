<form wire:submit="save" class="grid grid-cols-2 items-end gap-4">
    <h2 id="modal-title" class="col-span-2 font-display text-title font-bold">Página do negócio</h2>
    <p class="col-span-2 -mt-2 text-ink-soft">Preencha o que não está marcado como opcional.</p>

    <div class="col-span-2">
        <x-field field="logoFile" label="Logo, em JPG, PNG ou WebP de até 4 MB (opcional)" type="file" accept="image/jpeg,image/png,image/webp" />
    </div>

    <div class="col-span-2">
        <x-field field="page.title" label="Título" maxlength="40" required />
    </div>
    <div class="min-w-0">
        <x-field field="page.since" label="Atende desde (opcional)" type="date" />
    </div>
    <div class="col-span-2">
        <x-field field="page.description" label="Descrição" as="textarea" rows="3" maxlength="150" required />
    </div>
    <div class="min-w-0">
        <x-field field="address.zip_code" label="CEP" x-mask="99999-999" wire:model.live.blur="address.zip_code" required />
    </div>
    <div class="col-span-2">
        <x-field field="address.address" label="Rua" maxlength="60" required />
    </div>
    <div class="min-w-0">
        <x-field field="address.number" label="Número" maxlength="10" required />
    </div>
    <div class="min-w-0">
        <x-field field="address.complement" label="Complemento (opcional)" maxlength="10" />
    </div>
    <div class="col-span-2">
        <x-field field="address.neighborhood" label="Bairro" maxlength="60" required />
    </div>
    <div class="col-span-2">
        <x-field field="address.city" label="Cidade" maxlength="60" required />
    </div>
    <div class="min-w-0">
        <x-field field="address.uf" label="Estado" maxlength="2" required />
    </div>
    <div class="col-span-2">
        <x-field field="page.whatsapp" label="WhatsApp com DDD (opcional)" type="tel" maxlength="15" x-mask:dynamic="maskPhone" />
    </div>
    <div class="col-span-2">
        <x-field field="page.instagram" label="Instagram (opcional)" type="url" placeholder="https://instagram.com/..." />
    </div>
    <div class="col-span-2">
        <x-field field="page.facebook" label="Facebook (opcional)" type="url" placeholder="https://facebook.com/..." />
    </div>
    <div class="col-span-2">
        <x-field field="page.youtube" label="YouTube (opcional)" type="url" placeholder="https://youtube.com/..." />
    </div>
    <div class="col-span-2">
        <x-field field="page.tiktok" label="TikTok (opcional)" type="url" placeholder="https://tiktok.com/..." />
    </div>

    @error('form')
        <x-notice class="col-span-2">{{ $message }}</x-notice>
    @enderror

    <x-button type="submit" class="col-span-2">Salvar</x-button>
</form>
