<x-access title="Criar outra senha">
    <x-slot:lead><span class="wrap-anywhere">{{ $email === '' ? 'Abra o link que chegou no seu e-mail.' : 'Para a conta '.$email }}</span></x-slot:lead>

    @error('email')
        <x-notice>{{ $message }}</x-notice>
    @enderror

    <form wire:submit="resetPassword" class="flex max-w-md flex-col gap-4">
        <x-field field="password" label="Nova senha" hint="Com 8 caracteres ou mais." type="password" autocomplete="new-password" required />
        <x-field field="password_confirmation" label="Repita a nova senha" type="password" autocomplete="new-password" required />
        <x-button type="submit">Salvar</x-button>
    </form>

    <x-button variant="link" :href="route('forgot-password')" wire:navigate>Pedir outro link</x-button>
</x-access>
