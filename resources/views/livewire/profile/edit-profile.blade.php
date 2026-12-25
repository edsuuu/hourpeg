<section class="grid gap-4 border-t border-ink-soft pt-4 md:grid-cols-[12rem_minmax(0,1fr)]">
    <h2 class="font-display text-lg font-bold">Seus dados</h2>

    <form wire:submit="saveProfile" class="flex flex-col gap-4">
        <x-field field="name" label="Nome completo" maxlength="40" autocomplete="name" required />
        <x-field field="cellphone" label="Celular" type="tel" maxlength="15" autocomplete="tel" x-mask:dynamic="maskPhone" />
        <p class="text-ink-soft">E-mail de acesso: <span class="wrap-anywhere">{{ $email }}</span></p>

        @error('form')
            <x-notice>{{ $message }}</x-notice>
        @enderror

        <x-button type="submit" class="self-start">Salvar dados</x-button>
    </form>
</section>
