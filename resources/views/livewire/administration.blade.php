<div class="mx-auto flex w-full max-w-5xl flex-col gap-6 px-4 py-6 lg:px-6" wire:poll.30s>
    <x-page-header title="Administração">
        <p>O que existe nesta instalação.</p>
    </x-page-header>

    <dl class="flex flex-wrap gap-x-10 gap-y-3">
        @foreach ($counts as $label => $count)
            <div class="flex items-baseline gap-2">
                <dt class="text-ink-soft">{{ $label }}</dt>
                <dd class="font-display text-hour font-bold tabular-nums">{{ $count }}</dd>
            </div>
        @endforeach
    </dl>

    <section aria-labelledby="recent-title" class="flex flex-col gap-3">
        <h2 id="recent-title" class="font-display text-lg font-bold">Negócios mais recentes</h2>
        @if ($recentTenants->isEmpty())
            <x-empty title="Nenhum negócio cadastrado">
                <p>O primeiro aparece aqui assim que alguém criar a conta.</p>
            </x-empty>
        @else
            <ul class="list divide-y divide-line">
                @foreach ($recentTenants as $tenant)
                    <li wire:key="tenant-{{ $tenant->id }}" class="p-4 wrap-anywhere">{{ $tenant->name }}</li>
                @endforeach
            </ul>
            <x-button variant="link" :href="route('tenants')">Ver todos os negócios</x-button>
        @endif
    </section>

    <x-logout />
</div>
