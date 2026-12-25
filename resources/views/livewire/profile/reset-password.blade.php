<section class="grid gap-4 border-t border-ink-soft pt-4 md:grid-cols-[12rem_minmax(0,1fr)]">
    <h2 class="font-display text-lg font-bold">Alterar senha</h2>

    <form wire:submit="saveNewPassword" class="flex flex-col gap-4">
        <x-field field="currentPassword" label="Senha atual" type="password" autocomplete="current-password" required />
        <x-field field="newPassword" label="Nova senha" hint="Com 8 caracteres ou mais." type="password" autocomplete="new-password" required />
        <x-field field="confirmNewPassword" label="Repita a nova senha" type="password" autocomplete="new-password" required />

        @error('form')
            <x-notice>{{ $message }}</x-notice>
        @enderror

        <x-button type="submit" class="self-start">Trocar senha</x-button>
    </form>
</section>
