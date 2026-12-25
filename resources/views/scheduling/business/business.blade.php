@section('title', 'Negócio · '.config('app.name'))

<x-app-layout>
    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 px-4 py-6 lg:px-6">
        <x-page-header title="Negócio">
            <p>O que você oferece, quando atende e quem entra no painel.</p>
        </x-page-header>

        @foreach ([
            'O que você oferece' => [
                'procedimentos' => ['Procedimentos', 'Nome, preço e duração do que o cliente escolhe'],
                'profissionais' => ['Profissionais', 'Quem atende, o que faz e o expediente de cada um'],
                'produtos' => ['Produtos', 'Preço e estoque do que você vende no balcão'],
            ],
            'Quando atende' => [
                'folgas' => ['Folgas', 'Dias inteiros sem atendimento'],
                'bloqueios' => ['Bloqueios', 'Um trecho do dia fechado para reservas'],
                'regras' => ['Regras', 'Fuso, grade de horários, antecedência e prazo para cancelar'],
            ],
            'Conta' => [
                'usuarios' => ['Usuários', 'Quem pode entrar no painel'],
                'perfil' => ['Perfil', 'Seus dados, a senha e as sessões abertas'],
                '/' => ['Página pública', 'O endereço que você manda para os clientes, e onde se edita o texto e o logo'],
            ],
        ] as $group => $links)
            <section aria-labelledby="group-{{ $loop->iteration }}" class="grid gap-x-8 gap-y-2 border-t border-ink-soft pt-3 md:grid-cols-[13rem_minmax(0,1fr)]">
                <h2 id="group-{{ $loop->iteration }}" class="font-display text-lg font-bold">{{ $group }}</h2>
                <ul class="divide-y divide-line">
                    @foreach ($links as $path => [$label, $description])
                        <li>
                            <a href="{{ url($path) }}" @if ($path !== '/') wire:navigate @endif class="choice grid min-h-14 content-center gap-x-6 px-2 py-2 sm:grid-cols-[9rem_minmax(0,1fr)]">
                                <span class="font-semibold">{{ $label }}</span>
                                <span class="text-ink-soft">{{ $description }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-ink-soft pt-3">
            <p class="wrap-anywhere">Você entrou como <strong>{{ auth()->user()->name }}</strong></p>
            <x-logout />
        </div>
    </div>
</x-app-layout>
