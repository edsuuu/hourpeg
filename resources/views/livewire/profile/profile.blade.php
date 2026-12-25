<div class="mx-auto flex w-full max-w-5xl flex-col gap-8 px-4 py-6 lg:px-6">
    <x-page-header title="Perfil" :is-in-business="! is_null(tenant())">
        <p>Seus dados de acesso.</p>
    </x-page-header>

    <livewire:profile.edit-profile />
    <livewire:profile.reset-password />
    <livewire:profile.sessions-profile />
</div>
