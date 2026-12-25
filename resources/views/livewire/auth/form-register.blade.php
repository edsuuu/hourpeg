<x-access title="Crie sua conta">
    <x-slot:lead>Depois dela, cadastre os serviços e o expediente e mande o link para os clientes.</x-slot:lead>

    <form wire:submit="save" class="grid gap-4 sm:grid-cols-2">
        <div class="sm:col-span-2">
            <x-field field="name" label="Nome completo" autocomplete="name" required />
        </div>
        <div class="sm:col-span-2">
            <x-field field="email" label="E-mail" type="email" autocomplete="username" required />
        </div>
        <div class="sm:col-span-2">
            <x-field field="nameBusiness" label="Nome do negócio" required />
        </div>
        <div class="sm:col-span-2">
            <x-field field="domain" label="Endereço da sua página" :suffix="'.'.config('app.base_domain', 'localhost')" maxlength="30" required
                     autocapitalize="none" oninput="this.value = this.value.toLowerCase().replace(/[^a-z0-9-]/g, '')" />
        </div>
        <x-field field="documents" label="CPF ou CNPJ" required wire:model.live.blur="documents" oninput="this.value = documentMask(this.value)" />
        <x-field field="cellphone" label="Celular" type="tel" autocomplete="tel" x-mask="(99) 99999-9999" required />
        <x-field field="password" label="Senha" hint="Com 8 caracteres ou mais." type="password" autocomplete="new-password" required />
        <x-field field="passwordConfirmation" label="Repita a senha" type="password" autocomplete="new-password" required />
        <div class="sm:col-span-2">
            <x-field field="timezone" label="Fuso do negócio" as="select" required>
                @foreach ($timezones as $option)
                    <option value="{{ $option }}">{{ $option }}</option>
                @endforeach
            </x-field>
        </div>

        @error('form')
            <x-notice class="sm:col-span-2">{{ $message }}</x-notice>
        @enderror

        <x-button type="submit" class="sm:col-span-2">Criar minha conta</x-button>
    </form>

    <p class="flex flex-wrap items-center gap-x-3">
        Já tem conta?
        <x-button variant="link" :href="route('login')" wire:navigate>Entrar</x-button>
    </p>
</x-access>
