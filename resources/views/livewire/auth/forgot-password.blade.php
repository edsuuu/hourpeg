<x-access title="Esqueceu a senha?">
    <x-slot:lead>Mandamos um link para você criar outra.</x-slot:lead>

    <form wire:submit="send" class="flex max-w-md flex-col gap-4">
        <x-field field="email" label="Seu e-mail" type="email" autocomplete="username" required />
        <x-button type="submit">Enviar o link</x-button>
    </form>

    <x-button variant="link" :href="route('login')" wire:navigate>Voltar para a entrada</x-button>
</x-access>
