{{-- A tela do cliente e do acesso: uma coluna da largura de um celular, com a régua do dia na margem. --}}
<div {{ $attributes->class('column') }}>
    <header @class(['flex flex-wrap items-center gap-x-4', 'min-h-11' => $top->hasActualContent()])>
        {{ $top }}
        <p role="status" data-status class="ml-auto"></p>
        {{ $account ?? '' }}
    </header>

    {{ $slot }}

    <footer class="mt-auto pt-6 text-sm text-ink-soft">Feito com {{ config('app.name') }}</footer>
</div>
