<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Design system, {{ config('app.name') }}</title>
    <link rel="icon" href="data:,">
    <style>{!! $css !!}</style>
    <style>
        .ds { display: grid; gap: 1rem 2.5rem; border-top: 1px solid var(--color-ink-soft); padding-block: 1.25rem 2.5rem; scroll-margin-top: 1rem; }
        .ds > * { min-width: 0; }
        .ds > div { display: flex; flex-direction: column; gap: 1.25rem; }
        .ds h2 { font: 700 var(--text-title)/1.2 var(--font-display); }
        .ds h2 + p { margin-top: 0.5rem; color: var(--color-ink-soft); }
        @media (width >= 64rem) { .ds { grid-template-columns: 18rem minmax(0, 1fr); } }
        .ds pre { border: 1px solid var(--color-line); border-radius: var(--radius-block); background: var(--color-surface); padding: 0.75rem 1rem; font: 0.8125rem/1.6 Menlo, Consolas, ui-monospace, monospace; white-space: pre-wrap; overflow-wrap: anywhere; }
        .ds-colors th, .ds-colors td { padding: 0.375rem 0.75rem 0.375rem 0; text-align: left; font-weight: 400; }
        .ds-colors td span { display: inline-block; width: 1.5rem; height: 1.5rem; margin-right: 0.5rem; border: 1px solid var(--color-ink-soft); border-radius: 6px; background: var(--swatch); vertical-align: middle; }
        .ds-row { display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem; }
        .ds-focus { outline: 2px solid var(--color-accent); outline-offset: 2px; }
        .ds-narrow { max-width: 26.25rem; }
        .ds .board-day { flex: none; overflow: visible; }
        @media (width < 48rem) { .ds .board-day { margin-inline: -1rem; } }
    </style>
</head>
<body>
<main class="mx-auto max-w-5xl px-4 py-10">
    <h1 class="font-display text-hour font-bold">Uma coluna e uma régua</h1>
    <p class="mt-3 max-w-prose">O produto vende horário que não se sobrepõe. Por isso tudo se mede em tempo: a tela do cliente é uma coluna de celular com a régua do dia na margem, e o painel é a mesma régua com uma coluna por profissional.</p>
    <nav class="mt-4 mb-8 flex flex-wrap gap-x-5" aria-label="Seções">
        @foreach (['colors' => 'Cores', 'typography' => 'Tipografia', 'sizes' => 'Medidas', 'ruler' => 'Régua', 'piece' => 'Hora escolhida', 'board' => 'Agenda do dia', 'buttons' => 'Botões', 'fields' => 'Campos', 'notices' => 'Avisos', 'service' => 'Serviço', 'lists' => 'Listas', 'motion' => 'Movimento'] as $id => $name)
            <a href="#{{ $id }}" class="inline-flex min-h-11 min-w-11 items-center text-accent underline underline-offset-4">{{ $name }}</a>
        @endforeach
    </nav>

    <section class="ds" id="colors">
        <div>
            <h2>Cores</h2>
            <p>O tema segue o sistema. Azul é o que se toca, marinho é horário reservado; vermelho, verde e âmbar só em situação. Borda de campo usa ink-soft; line é só divisória. Os pares passam em <code>node qa/contrast.mjs</code>.</p>
        </div>
        <div>
            <table class="ds-colors">
                <thead><tr><th scope="col">Token</th><th scope="col">Claro</th><th scope="col">Escuro</th></tr></thead>
                <tbody>
                    @foreach ($light as $name => $value)
                        <tr>
                            <th scope="row">{{ $name }}</th>
                            <td><span style="--swatch: {{ $value }}"></span><code>{{ $value }}</code></td>
                            <td><span style="--swatch: {{ $dark[$name] }}"></span><code>{{ $dark[$name] }}</code></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="ds" id="typography">
        <div>
            <h2>Tipografia</h2>
            <p>Gabarito 700 em três tamanhos: nome, pergunta da etapa e hora. Inter no resto, com 16 px em campo e parágrafo.</p>
        </div>
        <div>
            <p class="font-display text-hour font-bold tabular-nums">09:45</p>
            <p class="font-display text-question font-bold">Que horas?</p>
            <p class="font-display text-title font-bold">Studio Aurora</p>
            <p>Os números têm largura fixa: <span class="tabular-nums">09:15, 11:45, 18:30</span>.</p>
            <p class="text-sm text-ink-soft">Apoio em 14 px: fuso, legenda e rodapé.</p>
            <pre><code>font-display text-hour font-bold tabular-nums   40 px
font-display text-question font-bold   28 px
font-display text-title font-bold   22 px</code></pre>
        </div>
    </section>

    <section class="ds" id="sizes">
        <div>
            <h2>Medidas</h2>
            <p>Coluna de 420 px. Horário com 48 px de altura e raio 12. Na agenda, 15 minutos são 16 px no computador e 20 px no celular. Toque de 44 px ou mais.</p>
        </div>
        <div class="ds-narrow">
            <span class="slot slot-free">Livre</span>
            <button type="button" class="slot slot-free" aria-pressed="true">Escolhido</button>
            <span class="slot slot-busy hatch"><span>Ocupado</span></span>
            <span class="slot slot-unfit">Não cabe</span>
        </div>
    </section>

    <section class="ds" id="ruler">
        <div>
            <h2>Régua</h2>
            <p>Livre é botão. Ocupado, pausa e "não cabe" são só texto, fora da ordem do teclado.</p>
        </div>
        <div>
            <div class="md:pl-24"><x-ruler :rows="$rows" :slot-interval="30" /></div>
            <pre><code>&lt;x-ruler :rows="$rows" :slot-interval="30" :lost-time="$lostTime" /&gt;</code></pre>
        </div>
    </section>

    <section class="ds" id="piece">
        <div>
            <h2>Hora escolhida</h2>
            <p>A hora em 40 px e o trecho da régua que ela ocupa.</p>
        </div>
        <div>
            <x-ruler-piece :piece="$piece" caption="Reserva confirmada" />
            <x-ruler-piece :piece="$piece" caption="Reserva cancelada: o bloco sai da régua" cancelled />
            <pre><code>&lt;x-ruler-piece :piece="$booking-&gt;rulerPiece()" :cancelled="! $isActive" /&gt;</code></pre>
        </div>
    </section>

    <section class="ds" id="board">
        <div>
            <h2>Agenda do dia</h2>
            <p>Uma linha de grade a cada 5 minutos: a altura é a duração. A linha só cresce até o mínimo do toque de um horário curto, igual em todas as colunas, e a régua acompanha. O bloco mostra nome e hora; serviço e telefone entram quando cabem inteiros. Folga aparece junto do nome e no primeiro vão livre.</p>
        </div>
        <div>
            <x-board :board="$board" />
            <pre><code>&lt;x-board :board="$board" /&gt;   DrawsBoard::board($day, $professionals, $entries)</code></pre>
        </div>
    </section>

    <section class="ds" id="buttons">
        <div>
            <h2>Botões</h2>
        </div>
        <div>
            <div class="ds-row">
                <x-button>Confirmar</x-button>
                <x-button variant="secondary">Copiar link</x-button>
                <x-button variant="danger">Sim, cancelar</x-button>
                <x-button variant="danger-outline">Cancelar reserva</x-button>
                <x-button variant="link">Voltar</x-button>
            </div>
            <p>Estados</p>
            <div class="ds-row">
                <x-button class="ds-focus">Em foco</x-button>
                <x-button data-loading aria-disabled="true">Enviando</x-button>
                <x-button disabled>Desligado</x-button>
            </div>
            <pre><code>&lt;x-button variant="secondary"&gt;Copiar link&lt;/x-button&gt;</code></pre>
        </div>
    </section>

    <section class="ds" id="fields">
        <div>
            <h2>Campos</h2>
        </div>
        <div>
            <x-field field="ds_name" label="Nome" value="Ana Lima" />
            <x-field field="ds_email" label="E-mail" type="email" />
            <x-field field="ds_select" label="Categoria" as="select"><option>Cabelo</option></x-field>
            <x-field field="ds_text" label="Descrição" as="textarea" rows="2" hint="Até 150 letras." />
            <pre><code>&lt;x-field field="email" label="E-mail" type="email" autocomplete="email" /&gt;</code></pre>
        </div>
    </section>

    <section class="ds" id="notices">
        <div>
            <h2>Avisos</h2>
        </div>
        <div>
            <x-notice tone="ok">Horário remarcado.</x-notice>
            <x-notice tone="warn">Nenhum horário livre nos próximos dias.</x-notice>
            <x-notice>Esse horário acabou de ser reservado. Escolha outro.</x-notice>
            <pre><code>&lt;x-notice tone="warn"&gt;Nenhum horário livre.&lt;/x-notice&gt;</code></pre>
        </div>
    </section>

    <section class="ds" id="service">
        <div>
            <h2>Serviço</h2>
            <p>A duração é desenhada na mesma escala para todos os serviços: um traço a cada 5 minutos.</p>
        </div>
        <div>
            <button type="button" class="choice flex w-full flex-col gap-1 border-y border-line px-2 py-3 text-left"><x-procedure :procedure="$procedure" /></button>
            <pre><code>&lt;x-procedure :procedure="$procedure" /&gt;</code></pre>
        </div>
    </section>

    <section class="ds" id="lists">
        <div>
            <h2>Listas</h2>
            <p>Tabela só em Clientes e nas listas do Negócio; no celular cada linha vira um item. Preço, telefone e botão não quebram no meio. Criar e editar abrem a folha que sobe do rodapé.</p>
        </div>
        <div>
            <x-page-header title="Clientes">
                <p>Quem já reservou com você.</p>
                <x-slot:actions><x-button>Novo</x-button></x-slot:actions>
            </x-page-header>
            <div class="list">
                <table class="table-list">
                    <thead><tr><th scope="col">Nome</th><th scope="col">Telefone</th></tr></thead>
                    <tbody><tr><td class="is-long font-semibold">Ana Lima</td><td data-label="Telefone">(11) 90000-0001</td></tr></tbody>
                </table>
            </div>
            <x-empty title="Nenhuma folga marcada">
                <p>Marque feriados e férias aqui.</p>
            </x-empty>
            <pre><code>&lt;x-page-header title="Folgas" is-in-business&gt; … &lt;/x-page-header&gt;
&lt;x-empty title="Nenhuma folga marcada"&gt; … &lt;/x-empty&gt;
&lt;x-sheet show="$wire.formOpen" close="closeForm" title="Nova folga"&gt; … &lt;/x-sheet&gt;</code></pre>
        </div>
    </section>

    <section class="ds" id="motion">
        <div>
            <h2>Movimento</h2>
            <p>Três gestos: o bloco se encaixa na régua em 120 ms; o horário perdido recusa, 6 px para cada lado, duas vezes em 240 ms; a folha sobe em 180 ms. Com "reduzir movimento" ligado no sistema, nada anima.</p>
        </div>
        <div>
            <div data-replay class="ds-narrow flex flex-col gap-5">
                <x-ruler-piece :piece="$piece" />
                <span class="slot slot-busy slot-lost">Ocupado</span>
            </div>
            <x-button variant="secondary" data-replay-button class="self-start">Repetir</x-button>
            <pre><code>--ease-fit: cubic-bezier(0.2, 0.9, 0.3, 1);
    --animate-fit: fit 120ms var(--ease-fit) both;</code></pre>
        </div>
    </section>
</main>
<script>
    document.querySelector('[data-replay-button]').addEventListener('click', () => {
        const demo = document.querySelector('[data-replay]');
        demo.replaceWith(demo.cloneNode(true));
    });
</script>
</body>
</html>
