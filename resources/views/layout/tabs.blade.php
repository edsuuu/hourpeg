<nav aria-label="Principal" class="tabs">
    @foreach (tenant() ? [
        'dashboard' => ['Hoje', 'clock', ['dashboard']],
        'agenda' => ['Agenda', 'calendar-days', ['agenda', 'agenda/*']],
        'clientes' => ['Clientes', 'user-group', ['clientes']],
        'negocio' => ['Negócio', 'building-storefront', ['negocio', 'procedimentos', 'profissionais', 'profissionais/*', 'produtos', 'folgas', 'bloqueios', 'regras', 'usuarios', 'perfil']],
    ] : [
        'dashboard' => ['Painel', 'home', ['dashboard']],
        'tenants' => ['Negócios', 'building-storefront', ['tenants']],
        'usuarios' => ['Usuários', 'users', ['usuarios']],
        'perfil' => ['Perfil', 'user-circle', ['perfil']],
    ] as $path => [$label, $icon, $paths])
        <a href="{{ url($path) }}" wire:navigate class="tab" @if (request()->is($paths)) aria-current="page" @endif>
            <x-dynamic-component :component="'heroicon-o-'.$icon" class="size-6" aria-hidden="true" />
            {{ $label }}
        </a>
    @endforeach
</nav>
