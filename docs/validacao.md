# Validação

A rodada mais nova é a quarta, em 25/12/2026, da 1h38 às 2h05, no commit `24ce042`, em dois clones limpos, com as telas novas. Ela vem primeiro. As outras são de 24/12, menos as correções da revisão das telas e as dos defeitos 11 a 14, feitas em 25/12.

**Resultado:** nenhum dos 41 critérios regrediu. Em 12 deles (1, 2, 8, 9, 10, 13, 14, 15, 25, 32, 35 e 39) uma parte não foi testada, e a tabela diz qual. A quarta rodada confirmou no produto a correção dos defeitos 0 a 10 e achou quatro novos (11 a 14). O dev corrigiu os quatro depois dela, com os comandos em "Correções dos defeitos 11 a 14"; falta outra pessoa repetir a jornada.

**Depois das rodadas:** o CI passou na `main` ([51908486579](https://github.com/edsuuu/hourpeg/actions/runs/51908486579)), com 233 testes em SQLite e em MySQL e com `qa/screens.mjs`, `qa/keyboard.mjs` e `qa/site.mjs` em Chromium, Firefox e WebKit. A página foi publicada ([51896677260](https://github.com/edsuuu/hourpeg/actions/runs/51896677260)) e responde 200. O "não testado" de cada rodada abaixo vale para a data dela.

Os nomes de comando, teste, roteiro e imagem são os de hoje, em inglês. As saídas coladas são as de cada rodada. Fora a da troca do nome, todas são anteriores a `hourpeg`: os commits citados são do repositório anterior. Doze imagens da jornada à mão, que mostravam nomes antigos, saíram do repositório.

## CI no Linux

Execução 51821783101, em 25/12/2026, no commit `7a108cc` da branch `work/ci`: 233 testes em SQLite e em MySQL 8.4, inclusive os 80 pedidos simultâneos, e 123 telas em cada um dos três navegadores, nas seis larguras. As duas execuções anteriores falharam, e as causas estão em `docs/decisoes.md`.

## Página pública refeita

Execução 51885293122, em 26/12/2026, no commit `e4069e0`. Os navegadores desenharam a cena pelo processador.

| Comando | Resultado |
|---|---|
| `xvfb-run -a node qa/site.mjs chromium` | 35 aberturas sem falha, em 34 minutos |
| `xvfb-run -a node qa/site.mjs firefox` | 31 aberturas sem falha, em 7 minutos |
| `xvfb-run -a node qa/site.mjs webkit` | 31 aberturas sem falha, em 8 minutos |

Depois disso só mudou a coluna do aviso da recusa nas janelas de menos de 1280 px. No commit `49cc763` (execução 51888966252), 768 e 1024 px foram repetidos nos três navegadores, sem falha; 320 e 375 px não.

Defeitos menores da revisão: execução 51893181003, em 26/12/2026, no commit `e285b99`, com a página em job próprio. A anterior (51891332832) reprovou o contraste em 1024 e em 1920 px, larguras que ninguém tinha medido, e as duas foram corrigidas.

| Job | Resultado |
|---|---|
| `site (chromium, 320 1024)` | 13 aberturas sem falha, em 15 minutos |
| `site (chromium, 375 768)` | 13 aberturas sem falha, em 11 minutos |
| `site (chromium, 1440)` | 7 aberturas sem falha, em 14 minutos |
| `site (chromium, 1920)` | 7 aberturas sem falha, em 9 minutos |
| `site (firefox)` | 31 aberturas sem falha, em 6 minutos |
| `site (webkit)` | 31 aberturas sem falha, em 9 minutos |

São as seis larguras com movimento, com movimento reduzido, pelo teclado, sem WebGL e sem JavaScript. O contraste contra a cena só foi medido no Chromium: em 320, 375, 768 e 1440 px na primeira vez e nas seis larguras nesta última, inclusive com você às 09:45 e Bruno às 17:00. `node qa/record.mjs` rodou no Linux (execução 51880367174) e as telas do cliente saíram iguais às de `site/assets`, comparadas a olho. Não testado: fluidez em celular e placa de vídeo de verdade, e leitor de tela.

## Troca do nome para hourpeg

Feita pelo dev em 25/12/2026, depois das correções dos defeitos 11 a 14. O nome, o símbolo e as portas dos testes mudaram; a regra de negócio, não.

| Comando | Resultado |
|---|---|
| `composer validate --no-check-publish` | válido, com o `composer.lock` em dia |
| `npm run build` | passou |
| `composer test` | 233 passaram (1792 asserções), 24,14 s |
| `vendor/bin/pint --test` e `node qa/contrast.mjs` | passaram |
| `node qa/screens.mjs chromium 375 768 1440` | 123 telas, claro e escuro, sem falha; imagens regravadas |
| `node qa/record.mjs` | vídeo, capa e as quatro imagens da agenda regravados |
| `node qa/site.mjs` | 108 aberturas em Chromium, Firefox e WebKit, nas seis larguras, sem falha |

- Uma leitura de texto por programa em todas as imagens de `docs/evidencias/` e `site/assets/` achou o nome antigo só em imagens de `docs/evidencias/qa/`, que saíram junto com outras duas de nome ainda mais velho. O vídeo foi visto quadro a quadro, um por segundo, nos dois formatos.
- **Não testado nesta rodada:** `qa/keyboard.mjs`, as telas do produto em Firefox e WebKit, o CI e a página no endereço público.

## Quarta rodada: a jornada nas telas novas

README seguido do zero. No clone só mudaram `APP_URL` e a porta do Vite, por regra de quem rodou o teste. Navegador sem janela, com toque e 375 x 740 px para o celular, e 1440 x 900 px para o computador.

| O que foi feito | Resultado |
|---|---|
| `composer setup` em clone limpo | saída 0, 8,4 s, com pacotes em cache |
| `composer dev` e `curl` | página inicial, `studio-demo` e `oficina-demo` com 200; `nao-existe` responde 302 para `http://localhost:4270/`; Google com 404 |
| `composer test` em clone sem `.env` | 230 passaram (1751 asserções), 23,10 s |
| `vendor/bin/pint --test` e `node qa/contrast.mjs` | passaram |
| `node qa/screens.mjs chromium` | 120 telas em 320, 375, 768, 1024, 1440 e 1920 px, claro e escuro, sem falha, 284 s |
| `node qa/screens.mjs firefox webkit 320 1440` | 120 telas em cada um, nas duas larguras, sem falha |
| `node qa/keyboard.mjs chromium`; `firefox webkit 320 1440` | sem falha |
| `node qa/site.mjs chromium`; `firefox webkit 320 1440` | 36 e 24 aberturas, sem falha |
| `node qa/site.mjs navegador-errado` | saída 1, com a lista do que aceita |
| `node qa/record.mjs` | saída 0; vídeo, capa e as quatro imagens da agenda regravados |

**Cliente no celular (16 conferências, todas passaram)**

| Passo | Resultado |
|---|---|
| Reserva de Corte com Lia Prado, 28/12 às 10:00 | "Horário reservado" e a hora à vista, sem rolar; 09:30, 10:00 e 10:30 somem para outro cliente |
| Remarca pelo link para 14:00 | "Horário remarcado." à vista; 10:00 volta e 14:00 sai |
| Cancela pelo link | "Reserva cancelada" à vista; 14:00 volta |
| Dois celulares confirmam 16:00 juntos, um em São Paulo e outro em Tóquio | um reservou; o outro leu "Esse horário acabou de ser reservado. Escolha outro.", à vista, e reservou 17:00 sem digitar os dados de novo |
| Token alterado, reserva inexistente e link em outro negócio | 404 nos três |
| Onze confirmações em 7 segundos | dez passaram; a 11ª leu "Espere um minuto" |
| E-mails da jornada | 14 na fila e no log: 7 para clientes e 7 para o negócio, um por mudança |

**Dono**

| Passo | Resultado |
|---|---|
| Agenda do dia em 1440 e 375 px | uma coluna por profissional, bloco com altura da duração, quatro abas embaixo no celular |
| Bloqueio em cima de reserva | recusado, com o motivo dentro da folha |
| Bloqueio de Caio das 10:00 às 11:00 | aparece na agenda; 10:00 e 10:30 somem da página pública |
| Folga de Lia em 28/12 | lista as duas reservas do dia; a agenda escreve "Folga" e mantém as reservas; o dia sai da página pública |
| Folga do negócio todo, 31/12 e 01/01 | os dois dias somem para todos os profissionais |
| Remarcar e cancelar pela folha da agenda | funcionam; o cancelamento pergunta antes |
| Agenda da semana | mostra reserva e bloqueio, mas não a folga (defeito 12) |
| Clientes | lista, busca e histórico certos |
| Editar página, com logo | salvou; o logo carrega na página pública |
| No celular: procedimento, profissional e expediente novos | o cliente reservou neles em seguida, sem a etapa de profissional; o aviso de expediente salvo fica fora da vista (defeito 11) |

**Um negócio não enxerga o outro:** a sessão da oficina recebeu 403 em 14 rotas do painel do estúdio. A reserva e o expediente do estúdio, pedidos no endereço da oficina, deram 404. Agenda e clientes da oficina só tinham os dela. Visitante sem login foi mandado para a entrada em 13 rotas.

**Imagens e vídeo.** As telas de `docs/evidencias/design/` foram regravadas pelo próprio `qa/screens.mjs`, na altura inteira da página, e as da jornada estão em `docs/evidencias/qa/`, como a pessoa vê, sem rolar depois da ação. O vídeo foi visto quadro a quadro, um por segundo. As principais telas foram olhadas em folhas de contato; as outras só passaram pelo roteiro.

**Não testado nesta rodada:** Safari de verdade, celular físico, leitor de tela, MySQL, SMTP, S3, Google, proxy, CI e envio final do cadastro (pede CPF ou CNPJ). O preenchimento por CEP não foi conferido: o endereço foi digitado, com o CEP inventado 00000-000, e salvou. As telas da administração só passaram pelo roteiro. Firefox e WebKit em 375, 768, 1024 e 1920 px ficaram com a rodada das telas. A instalação só migrada, a fila com SMTP parado e os dois lembretes juntos não foram repetidos à mão; ficam com a suíte e com as rodadas anteriores.

## Correções dos defeitos 11 a 14

Feitas pelo dev em 25/12/2026, das 2h às 2h45, depois da quarta rodada.

| Comando | Resultado |
|---|---|
| `composer test` | 232 passaram (1785 asserções), 24,64 s |
| `vendor/bin/pint --test` | passou |
| `node qa/screens.mjs chromium` | 122 telas em 320, 375, 768, 1024, 1440 e 1920 px, claro e escuro, sem falha |
| `node qa/screens.mjs panel firefox` e `panel webkit` | 79 telas em cada um, nas seis larguras, sem falha |
| `node qa/keyboard.mjs` | sem falha nos três navegadores, nas seis larguras |
| `node qa/site.mjs` | 108 aberturas nos três navegadores, sem falha |
| `node qa/record.mjs` | saída 0; só `agenda-light.png` e `agenda-dark.png` foram trocadas |

- **Antes da correção os testes reprovaram:** 12 na suíte (expediente, semana, cancelamento e folga de um dia) e nove telas em Chromium, 375 px. Entre elas `work-hours-saved`, `work-hours-error` e `rules-saved`: `the focus did not go to "Regras salvas."`.
- As telas `work-hours-saved` e `agenda-week-day-off` são novas. Nas telas que salvam pela agenda, o roteiro confere que o aviso ou o campo recusado tem o foco e está inteiro à vista, sem nada por cima.
- Expediente salvo, expediente recusado, Regras salvas e semana com folga foram olhados como a pessoa vê, em 375 x 740, 768 x 900 e 1440 x 900 px.
- Só as imagens que mudaram foram trocadas. As de `site-*` também atualizaram a data do vídeo, que estava atrasada.
- **Achado da revisão, corrigido às 2h55:** em Editar profissional, a recusa de um procedimento apagado em outra aba aparecia, mas o foco caía no começo da página. Era a única recusa da agenda fora de `x-field` e `x-notice`. A tela nova `professional-procedure-gone` apaga o procedimento em outra aba e reprovou antes, em Chromium, 375 e 1440 px. Depois passou nos três navegadores, nas seis larguras. `composer test`: 232 passaram; `node qa/keyboard.mjs chromium 375 1440`: sem falha.
- **Defeito do mesmo caso, corrigido:** o procedimento apagado sumia da lista mas continuava entre os escolhidos, e todo salvar seguinte era recusado. Agora a recusa aparece uma vez e o procedimento sai das escolhas. O teste novo em `ProfessionalsTest` reprovou antes. Em Chromium, 375 e 1440 px, o segundo Salvar gravou. `composer test`: 233 passaram.
- **Não testado:** leitor de tela de verdade (o anúncio foi conferido pelo foco e pelo nome acessível), Safari de verdade e celular físico. As telas do cliente não foram repetidas em Firefox e WebKit.

## Rodada das telas

Feita pelo dev em 24/12/2026, depois das correções. A quarta rodada repetiu a jornada.

| Comando | Resultado |
|---|---|
| `composer test` | 229 passaram (1745 asserções), 23,39 s |
| `vendor/bin/pint --test` e `node qa/contrast.mjs` | passaram; contraste nos dois temas |
| `node qa/screens.mjs` em Chromium, Firefox e WebKit | 119 telas em cada um, em 320, 375, 768, 1024, 1440 e 1920 px, claro e escuro, sem falha |
| `node qa/keyboard.mjs` nos três | sem falha nas seis larguras |
| `node qa/site.mjs` nos três | 36 aberturas em cada um, sem falha |
| `node qa/site.mjs navegador-errado` | saída 1, com a lista do que aceita |
| `node qa/record.mjs` | regravou o vídeo, a capa e as quatro imagens da agenda |

- As imagens de `docs/evidencias/design/` foram gravadas nesta rodada e de novo na quarta: Chromium em 375, 768 e 1440 px, claro e escuro. Foram olhadas em folhas de contato: as telas principais nas três larguras e as de estado em pelo menos uma, com parte delas no tema escuro.
- A primeira execução em Firefox e WebKit reprovou e levou a três correções no produto: o contraste da reserva sob o cursor no tema escuro, o foco que se perdia no Safari ao fechar um diálogo e o botão que encolhia abaixo do próprio texto.
- **Não testado nesta rodada:** Safari de verdade, celular físico, leitor de tela, o CI (que depende do repositório no GitHub) e a corrida HTTP além do que a suíte já faz.

## Correções da revisão das telas

Feitas pelo dev em 25/12/2026, sobre dois problemas da agenda do dia: a altura do bloco não era a duração, e a folga podia aparecer sem a palavra.

| Medida (negócio `noon`, tela Hoje, Chromium) | Antes | Depois |
|---|---|---|
| Quartos de hora sem reserva curta, 1440 px | 32,7 / 16 / 16 / 16 px | 16 / 16 / 16 / 16 px |
| O mesmo em 375 px | 35,3 / 20 / 20 / 20 px | 20 / 20 / 20 / 20 px |
| Reserva de 15 min em 375 px | 81 px | 48 px, o mínimo do toque |
| Reservas de 60 min em 375 px | 93 px | 78 px (80 menos a margem) |
| Reserva de 60 min ao lado de uma de 15, em 375 px | 156 px | 108 px |

| Comando | Resultado |
|---|---|
| `composer test` | 230 passaram (1751 asserções) |
| `vendor/bin/pint --test` e `node qa/contrast.mjs` | passaram |
| `node qa/screens.mjs` | 120 telas nos três navegadores, nas seis larguras, claro e escuro, sem falha |
| `node qa/keyboard.mjs` e `node qa/site.mjs` | sem falha; 108 aberturas da página |
| `node qa/record.mjs` | regravou as quatro imagens da agenda |

- `qa/inspect.mjs` agora mede as linhas e os blocos em toda tela com agenda. Contra o CSS de antes ele reprova: `row 1 with 22 px instead of 6.67`.
- A tela `agenda-day-off` é nova: folga com reserva às 08:00 e pausa de meia hora.
- A primeira execução inteira reprovou no WebKit: o bloco curto não escondia o serviço. Corrigido, e a bateria foi repetida do começo.
- Só as imagens da agenda, da tela Hoje e do design system foram trocadas. As outras telas não mudaram.
- **Não testado:** Safari de verdade, celular físico e leitor de tela.

## Terceira rodada

| O que foi feito | Resultado |
|---|---|
| `composer setup` em clone limpo | saída 0, 13 s, com pacotes em cache |
| `composer dev` e `curl` | página inicial, `studio-demo` e `oficina-demo` com 200; `nao-existe` responde 302 para `http://localhost:4275/` |
| `composer test` em clone sem `.env` | 228 passaram (1731 asserções), 24,69 s |
| `vendor/bin/pint --test` e `node qa/contrast.mjs` | passaram |
| `node qa/a11y.mjs` | 116 telas sem violação séria ou crítica, teclado sem falha |
| `node qa/screens.mjs` | 116 telas em 375, 768 e 1440 px, sem falha |
| `node qa/site.mjs chromium` | 27 aberturas sem falha |
| `node qa/site.mjs firefox 375` e `webkit 375` | 7 aberturas cada, sem falha |
| Dois celulares confirmam o mesmo horário juntos, um em São Paulo e outro em Tóquio | um reservou, o outro leu "Esse horário acabou de ser reservado"; os dois viam as mesmas horas |
| Remarcar, cancelar e três links inválidos | o horário antigo voltou a cada passo; 404 nos três links |
| Reserva inteira só com o teclado, em 375 px | concluída |
| Limite da reserva pública | dez confirmações ou remarcações passaram; a 11ª pediu espera |
| Dono em 1440 px | procedimentos, profissionais, expediente, folga, bloqueio, agenda, clientes, regras, produtos e logo sem falha nos critérios |
| Sessão de um negócio levada ao outro | 403 em 12 rotas do painel e 404 em `/agenda/1` |
| Só migrada, em produção, com `APP_NAME=Horamarca` | `admin:create` com saída 0, 1 usuário, 0 negócios, 2 papéis; o administrador abriu painel, negócios, usuários e `/log-viewer`; visitante não |
| Fila com SMTP em porta fechada | 3 tentativas, 6 de 6 e-mails em `failed_jobs` e as 2 reservas confirmadas |
| `queue:retry all` com um servidor SMTP local de teste | 6 de 6 entregues, cada um com negócio, hora e fuso certos |
| Dois `bookings:remind` ao mesmo tempo, com duas reservas próximas | dois lembretes, um por reserva; a execução seguinte não enviou nenhum |

Não foi repetido: `qa/record.mjs`, porque as telas não mudaram desde a gravação; a bateria de `site/` em todas as larguras no Firefox e no WebKit, que o dono pediu para deixar com o CI; e o produto nesses dois navegadores. Os dois MP4 foram vistos por um quadro a cada dois segundos: são o produto rodando, com dados inventados. Os nove arquivos de imagem e vídeo aparecem em `site/index.html` e carregam.

## Segunda rodada

Das 21h09 às 21h25, no commit `351b448`.

| O que foi feito | Resultado |
|---|---|
| `composer setup` em clone limpo | saída 0, 30 s |
| `composer dev` e `curl` | página inicial, `studio-demo` e `oficina-demo` com 200; `nao-existe` responde 302 para `http://localhost:4275/`; Google com 404 |
| `composer test` em clone sem `.env` | 226 passaram (1709 asserções), 23,84 s |
| `node qa/contrast.mjs` | saída 0 |
| `node qa/a11y.mjs` | 116 telas sem violação séria ou crítica, teclado sem falha |
| `node qa/screens.mjs` | 116 telas em 375, 768 e 1440 px, sem falha |
| `node qa/site.mjs chromium` | 27 aberturas sem falha |
| `node qa/site.mjs firefox 375` e `webkit 375` | 7 aberturas cada, sem falha |
| `vendor/bin/pint --test` | passou |
| Cliente em 375 px, dois celulares no mesmo horário | um reservou, o outro leu "Esse horário acabou de ser reservado"; remarcar, cancelar e os três links inválidos (404) sem falha |
| Dono, administrador e dois negócios, em 1440 px | sem falha nos critérios; os defeitos novos estão no fim |
| WebKit e Firefox em 320 e 375 px | reserva completa nos quatro casos; 11 telas do painel em 375 px sem rolagem horizontal nem erro no console |
| Instalação só migrada, em produção, com `APP_NAME=Horamarca` | `admin:create` com saída 0, 1 usuário, 0 negócios, 2 papéis |
| Fila com SMTP em porta fechada | 3 tentativas, 7 de 7 e-mails em `failed_jobs` e as 3 reservas confirmadas |
| Mesma fila com um servidor SMTP local de teste | 7 de 7 entregues, cada um com negócio, hora e fuso certos |
| Dois `bookings:remind` ao mesmo tempo | um só lembrete |

`qa/record.mjs` não foi repetido: o produto não mudou desde a gravação. Os dois vídeos em MP4 foram vistos por quadros tirados a cada um ou dois segundos e mostram o produto, com dados inventados; dos WebM, só codec, tamanho e duração foram conferidos. Os prints foram vistos na página, e os nove arquivos de imagem e vídeo aparecem em `site/index.html`. A bateria de `site/` nos três navegadores e em todas as larguras ficou na primeira rodada, porque o dono pediu para não repeti-la neste Mac.

## Ambiente

- macOS, PHP 8.4.20, Node 24.15, SQLite, Chrome sem janela nas telas do produto. `site/` também em Firefox e WebKit do Playwright, que na segunda rodada abriram ainda parte do produto.
- MySQL não está instalado nesta máquina.
- Portas entre 4270 e 4279 no lugar de 8000 e 5173, por regra de quem rodou o teste. No clone só mudaram `APP_URL` e a porta do Vite.
- Os caches do Composer e do npm já tinham os pacotes. Instalar sem cache não foi testado.

| Instalação | Como foi feita | Para que serviu |
|---|---|---|
| Clone limpo | `composer setup` e `composer dev` | reserva, remarcação, cancelamento e limite |
| Só migrada | seção de hospedagem do README, `migrate --force` e `admin:create`, em produção | dono, administração, isolamento, fila e lembrete |
| Clone sem `.env` | `composer test` | suíte |

Na primeira rodada, um roteiro de navegador fez a jornada nos dois primeiros em 375, 768 e 1440 px. Esses roteiros foram temporários e não ficaram no repositório. As imagens dela saíram do repositório com as telas antigas; as de cada estado, em `docs/evidencias/design/`.

## Prova exigida

Saída da primeira rodada, no commit `ec290ef`.

```text
$ node qa/record.mjs && node qa/a11y.mjs && node qa/site.mjs && composer test
24/12/2026 21:04:38
Prints, capas e vídeos gravados em site/assets.
aviso publico-email-confirmada: moderate landmark-one-main: html
aviso publico-email-confirmada: moderate region: body > table
aviso publico-email-negocio: moderate landmark-one-main: html
aviso publico-email-negocio: moderate region: body > table
aviso publico-email-cancelada: moderate landmark-one-main: html
aviso publico-email-cancelada: moderate region: body > table
aviso publico-email-senha: moderate landmark-one-main: html
aviso publico-email-senha: moderate region: .wrapper
116 telas sem violação séria ou crítica no axe e sem falha nos roteiros de teclado.
81 aberturas de site/ em chromium, firefox, webkit sem falha.
   INFO  Configuration cache cleared successfully.
   PASS  Tests\Unit\LicensesTest
  ✓ no package is available only under gpl or agpl
   PASS  Tests\Unit\Scheduling\AvailabilityTest
  ✓ offers the grid inside the work hours with the whole duration        0.01s
  ✓ hides every start that touches an occupied tick
  ✓ time off removes whole days with data set "termina na véspera"
  ✓ time off removes whole days with data set "termina no dia"
  ✓ time off removes whole days with data set "começa no dia"
  ✓ time off removes whole days with data set "começa no dia seguinte"
  ✓ respects notice past days and booking window
  ✓ daylight saving change neither invents nor repeats a time
  ✓ ticks cover the interval and alignment is five minutes
   PASS  Tests\Unit\Scheduling\TimezoneTest
  ✓ the same local time becomes the right instant with data set " são p… 0.01s
  ✓ the same local time becomes the right instant with data set " são paulo, dia em que lisboa atrasa"
  ✓ the same local time becomes the right instant with data set " manaus, dia em que lisboa adianta"
  ✓ the same local time becomes the right instant with data set " manaus, dia em que lisboa atrasa"
  ✓ the same local time becomes the right instant with data set " noronha, dia em que lisboa adianta"
  ✓ the same local time becomes the right instant with data set " noronha, dia em que lisboa atrasa"
  ✓ the same local time becomes the right instant with data set " lisboa, véspera de adiantar"
  ✓ the same local time becomes the right instant with data set " lisboa, dia em que adianta"
  ✓ the same local time becomes the right instant with data set " lisboa, véspera de atrasar"
  ✓ the same local time becomes the right instant with data set " lisboa, dia em que atrasa"
  ✓ no time is invented or repeated with data set "adianta: 01:00 e 01:30 não existem"
  ✓ no time is invented or repeated with data set "atrasa: 01:00 e 01:30 aparecem uma vez"
   PASS  Tests\Unit\Scheduling\RulerTest
  ✓ grid tells busy from free inside the work hours                      0.01s
  ✓ rows join neighbouring busy cells and keep the break in place
  ✓ the piece around a time stays inside the day
   PASS  Tests\Feature\Agenda\AgendaTest
  ✓ the day shows bookings and blocks in the business timezone           0.18s
  ✓ the week runs from monday to sunday and filters by professional      0.03s
  ✓ it walks by day or week and ignores a forged address                 0.03s
  ✓ the owner cancels past the customer deadline and the time is free    0.03s
  ✓ the owner reschedules to a free time                                 0.04s
  ✓ a taken time keeps the booking where it was                          0.04s
  ✓ an inactive professional only allows cancelling                      0.02s
  ✓ a block is not opened as a booking                                   0.02s
  ✓ the screens answer on the subdomain                                  0.05s
  ✓ overlapping finds what crosses the period and not what only touches… 0.02s
   PASS  Tests\Feature\Agenda\CustomersTest
  ✓ search finds by name email or phone                                  0.04s
  ✓ history shows what was typed on each booking                         0.02s
  ✓ the owner edits name and phone without touching past bookings        0.04s
  ✓ a customer with a future booking is not removed                      0.03s
  ✓ removing clears the copies on the old bookings                       0.04s
   PASS  Tests\Feature\Agenda\DashboardTest
  ✓ the owner sees the real numbers of today                             0.03s
  ✓ the administration sees real counts                                  0.01s
  ✓ the central panel is only for the administration                     0.01s
   PASS  Tests\Feature\Auth\AdministrationTest
  ✓ the command creates the first admin on a migrated only database      0.02s
  ✓ the command refuses a weak password or a wrong confirmation          0.01s
  ✓ only the admin opens the administration                              0.06s
  ✓ guests do not open the administration nor the log                    0.01s
  ✓ the admin filters users by business                                  0.01s
  ✓ demo owners have the owner role                                      0.02s
   PASS  Tests\Feature\Auth\RegisterTest
  ✓ creates owner business and initial rules on a migrated only databas… 0.05s
  ✓ the new business offers times in local time                          0.04s
  ✓ records the chosen timezone                                          0.04s
  ✓ refuses invalid data and records nothing with data set "endereço re… 0.04s
  ✓ refuses invalid data and records nothing with data set "endereço co… 0.04s
  ✓ refuses invalid data and records nothing with data set "endereço qu… 0.04s
  ✓ refuses invalid data and records nothing with data set "documento c… 0.04s
  ✓ refuses invalid data and records nothing with data set "documento c… 0.04s
  ✓ refuses invalid data and records nothing with data set "senhas dife… 0.04s
  ✓ refuses invalid data and records nothing with data set "fuso invent… 0.04s
  ✓ refuses invalid data and records nothing with data set "e-mail invá… 0.04s
  ✓ refuses a repeated address document or email                         0.07s
  ✓ the audit never keeps the password                                   0.05s
   PASS  Tests\Feature\Auth\GoogleTest
  ✓ without a key the button and the routes do not exist                 0.02s
  ✓ the return address comes from the route and app url                  0.01s
  ✓ a forged state is refused                                            0.01s
  ✓ enters only with an existing account and a verified email            0.02s
  ✓ an account linked to one google id refuses another                   0.01s
   PASS  Tests\Feature\Auth\LoginTest
  ✓ the entry link works once and only on the own subdomain              0.02s
  ✓ the entry link expires in one minute                                 0.02s
  ✓ a broken entry link goes back to login                               0.01s
  ✓ only five attempts per minute for the same email                     1.20s
  ✓ the answer does not tell whether the account exists                  0.47s
  ✓ changing the password ends the other sessions                        0.06s
  ✓ logout ends the session on the subdomain                             0.01s
   PASS  Tests\Feature\Auth\PasswordTest
  ✓ the answer is the same with or without an account                    0.46s
  ✓ the reset link works once                                            0.06s
  ✓ the link of one account does not change another                      0.24s
   PASS  Tests\Feature\Notices\NoticesTest
  ✓ each change warns the customer and the business                      0.03s
  ✓ every mail to the customer has the same link and the business time…  0.03s
  ✓ the mail reads name phone and email from the booking                 0.02s
  ✓ the confirmation screen shows the link and the time zone             0.13s
  ✓ failing to find the owner after saving does not report the booking…  0.12s
  ✓ a mail that cannot be queued does not undo the booking               0.03s
   PASS  Tests\Feature\Notices\QueueTest
  ✓ queue work sends each mail with its own business and the queue hold… 0.04s
  ✓ a late worker does not remind of what no longer holds                0.04s
   PASS  Tests\Feature\Notices\ReminderInTwoProcessesTest
  ✓ two reminder processes at once send each reminder once               3.54s
   PASS  Tests\Feature\Notices\ReminderTest
  ✓ the reminder goes once in the 24 hours before                        0.05s
  ✓ started bookings are not reminded                                    0.02s
  ✓ a reminder that cannot be queued is tried again                      0.02s
  ✓ the scheduler runs it every five minutes                             0.02s
   PASS  Tests\Feature\Cancel\CancelTest
  ✓ customer cancels by the link and the time is free again              0.12s
  ✓ after the deadline only the business cancels                         0.03s
  ✓ a booking is cancelled once                                          0.02s
  ✓ a block is not a booking to cancel                                   0.01s
   PASS  Tests\Feature\Catalog\ProceduresTest
  ✓ the owner creates and edits a procedure                              0.03s
  ✓ invalid values are refused                                           0.16s
  ✓ a procedure with a booking is deactivated instead of deleted         0.02s
  ✓ a procedure without bookings is deleted                              0.02s
  ✓ deleting a category keeps its procedures                             0.02s
  ✓ search and filter narrow the list                                    0.02s
  ✓ every button of the list opens something the panel accepts           0.04s
   PASS  Tests\Feature\Catalog\ProductsTest
  ✓ the owner creates edits and deletes a product                        0.03s
  ✓ invalid values are refused                                           0.07s
  ✓ deleting a category keeps its products                               0.02s
   PASS  Tests\Feature\ConcurrencyHttpTest
  ✓ eighty simultaneous bookings never overlap                           1.05s
  ✓ reschedules blocks and new bookings disputing one time have one win… 2.76s
  ✓ no worker outlives a server that crashed                             0.39s
   PASS  Tests\Feature\Availability\BlocksTest
  ✓ block occupies the time until it is removed                          0.30s
  ✓ block over a booking is refused                                      0.04s
  ✓ bad input is refused                                                 0.08s
  ✓ block cannot start at a time the clock change skips                  0.03s
  ✓ remove does not touch a customer booking                             0.02s
   PASS  Tests\Feature\Availability\WorkHoursTest
  ✓ two periods a day reach the public page                              0.24s
  ✓ bad work hours are refused without writing with data set "começa 09… 0.03s
  ✓ bad work hours are refused without writing with data set "termina 1… 0.03s
  ✓ bad work hours are refused without writing with data set "não é hor… 0.03s
  ✓ bad work hours are refused without writing with data set "sem fim"   0.03s
  ✓ bad work hours are refused without writing with data set "sem iníci… 0.03s
  ✓ bad work hours are refused without writing with data set "fim antes… 0.03s
  ✓ bad work hours are refused without writing with data set "períodos…  0.03s
  ✓ bad work hours are refused without writing with data set "segundo d… 0.03s
   PASS  Tests\Feature\Availability\TimeOffTest
  ✓ time off takes the days away and lists the bookings in them          0.54s
  ✓ time off of one professional or of the whole business                0.19s
  ✓ bad period is refused                                                0.04s
   PASS  Tests\Feature\Availability\ProfessionalsTest
  ✓ owner registers a professional and what they do                      0.05s
  ✓ bad input is refused                                                 0.03s
  ✓ deactivating lists the future bookings and keeps them                0.17s
   PASS  Tests\Feature\Availability\BusinessRulesTest
  ✓ owner saves the rules and the public page follows them               0.06s
  ✓ changing the timezone does not move a booking                        0.28s
  ✓ value out of the limits is refused with data set "fuso inventado"    0.02s
  ✓ value out of the limits is refused with data set "fuso vazio"        0.02s
  ✓ value out of the limits is refused with data set "grade de 20"       0.02s
  ✓ value out of the limits is refused with data set "antecedência nega… 0.02s
  ✓ value out of the limits is refused with data set "antecedência acim… 0.02s
  ✓ value out of the limits is refused with data set "janela zero"       0.02s
  ✓ value out of the limits is refused with data set "janela acima de u… 0.02s
  ✓ value out of the limits is refused with data set "prazo quebrado"    0.02s
  ✓ value out of the limits is refused with data set "prazo acima de 7…  0.02s
  ✓ every rule used by these screens has a message in portuguese         0.01s
   PASS  Tests\Feature\FailClosedTest
  ✓ without a business nothing is read and nothing is written            0.01s
  ✓ a business neither reads nor writes the row of another               0.01s
  ✓ every model with tenant id uses the trait                            0.01s
   PASS  Tests\Feature\Isolation\AccessTest
  ✓ the session of one business is refused in the other                  0.80s
  ✓ the owner logs out in the subdomain                                  0.50s
  ✓ the reset link is created after the answer                           0.63s
   PASS  Tests\Feature\Isolation\AgendaTest
  ✓ lists show nothing of the other business                             0.03s
  ✓ ids of the other business are refused                                0.03s
  ✓ a page replayed on another business changes nothing                  0.03s
  ✓ components refuse guests and owners of another business              0.02s
   PASS  Tests\Feature\Isolation\CatalogTest
  ✓ a form does not open a record of the other business with data set "… 0.02s
  ✓ a form does not open a record of the other business with data set "… 0.02s
  ✓ a form does not open a record of the other business with data set "… 0.02s
  ✓ a form does not open a record of the other business with data set "… 0.02s
  ✓ the category of the other business is refused                        0.03s
  ✓ lists show nothing of the other business                             0.03s
  ✓ the same name can exist in both businesses                           0.03s
   PASS  Tests\Feature\Isolation\CompletenessTest
  ✓ every livewire component has an isolation test                       0.02s
   PASS  Tests\Feature\Isolation\AvailabilityTest
  ✓ lists show nothing of the other business                             0.02s
  ✓ ids of the other business are refused                                0.07s
  ✓ locked ids cannot be swapped from the browser                        0.02s
  ✓ rules are saved only in the current business                         0.02s
  ✓ screens open for the owner and not for a visitor                     0.07s
  ✓ components refuse who is not from this business                      0.02s
   PASS  Tests\Feature\Isolation\EntryTest
  ✓ login leads only to the business of the account                      0.02s
  ✓ register does not take the address of another business               0.02s
  ✓ the reset cannot be pointed at another account                       0.01s
  ✓ forgot password answers the same with or without the account         0.02s
   PASS  Tests\Feature\Isolation\PanelTest
  ✓ panel components refuse guests and owners of another business        0.06s
  ✓ the side panel opens only what is on its list                        0.03s
  ✓ a guest cannot open a form through the public page                   0.01s
  ✓ users of another business are not listed even with the filter        0.02s
  ✓ saving the business page keeps timezone and rules and leaves the ot… 0.05s
  ✓ the business page refuses dangerous links and files                  0.03s
  ✓ cep fills the address and its failure does not block saving          0.04s
  ✓ the profile changes only the person logged in                        0.04s
  ✓ sessions show only the devices of the person logged in               0.01s
   PASS  Tests\Feature\Isolation\BookingTest
  ✓ the link opens only with its token and on its business               0.03s
  ✓ a block has no link                                                  0.02s
  ✓ a page of one business replayed on another changes nothing           0.03s
  ✓ the actions do not reach a booking of another business               0.02s
  ✓ the receipt cannot be pointed at another booking                     0.02s
   PASS  Tests\Feature\BookingLimitTest
  ✓ the eleventh confirmation in a minute waits and writes nothing       0.85s
  ✓ behind a trusted proxy each client is counted apart                  0.54s
   PASS  Tests\Feature\LivewireTenancyHttpTest
  ✓ livewire request sees only the business of the subdomain             0.46s
  ✓ the business is known when the web group runs                        0.04s
   PASS  Tests\Feature\ProductNameTest
  ✓ central and access screens show the product name                     0.05s
  ✓ panel screens show the product name                                  0.13s
  ✓ public business pages show the product name                          0.03s
  ✓ every email shows the product name                                   0.04s
   PASS  Tests\Feature\BusinessPageTest
  ✓ page lists what can be booked and the link arrives with it chosen    0.09s
  ✓ a lost time becomes busy on the ruler                                0.15s
   PASS  Tests\Feature\Reschedule\RescheduleTest
  ✓ customer reschedules by the link and the old time is free again      0.22s
  ✓ the new time may overlap the current one and the current one is not… 0.13s
  ✓ a taken time is refused and the booking keeps the old one            0.13s
  ✓ forged start is refused and the booking keeps the old one with data… 0.02s
  ✓ forged start is refused and the booking keeps the old one with data… 0.02s
  ✓ forged start is refused and the booking keeps the old one with data… 0.02s
  ✓ forged start is refused and the booking keeps the old one with data… 0.02s
  ✓ forged start is refused and the booking keeps the old one with data… 0.02s
  ✓ forged start is refused and the booking keeps the old one with data… 0.02s
  ✓ inactive procedure reschedules with the recorded duration            0.12s
  ✓ inactive professional does not reschedule but cancels                0.04s
  ✓ after the deadline the buttons are gone and the server refuses       0.04s
  ✓ cancelled booking is not rescheduled                                 0.02s
  ✓ the new time gets its own reminder                                   0.02s
  ✓ reschedule counts in the attempt limit                               0.22s
   PASS  Tests\Feature\BookingTest
  ✓ customer books step by step                                          0.17s
  ✓ same email with another name keeps each booking and the customer re… 0.02s
  ✓ misaligned start is refused without writing                          0.01s
  ✓ changed work hours do not allow overlap with an older booking        0.02s
  ✓ forged start is refused with data set "fora da grade"                0.01s
  ✓ forged start is refused with data set "no passado"                   0.01s
  ✓ forged start is refused with data set "antes da antecedência"        0.01s
  ✓ forged start is refused with data set "fora do expediente"           0.01s
  ✓ forged start is refused with data set "sem caber a duração"          0.01s
  ✓ forged start is refused with data set "depois da janela"             0.01s
  ✓ time off inactive and unrelated choices are refused                  0.01s
  ✓ block and booking dispute the same time                              0.02s
  ✓ the primary key is the last barrier                                  0.02s
  ✓ two professionals and two businesses accept the same time            0.29s
  ✓ a chosen professional who leaves is never replaced in silence        0.20s
  ✓ the only professional is not replaced after being shown              0.10s
  ✓ back skips the professional step only when there is no choice        0.23s
  ✓ page refuses bad input and ids of another business                   0.18s
  ✓ unknown subdomain goes back to the central domain with the port      0.02s
  ✓ demo exists only in a local install                                  0.03s
  Tests:    226 passed (1709 assertions)
  Duration: 23.52s
saída: 0
21:06:41
```

Outras execuções da primeira rodada:

| Comando | Resultado |
|---|---|
| `composer setup`, clone limpo | saída 0, 8,5 s |
| `composer test`, clone sem `.env`, três vezes | 226 passaram (1709 asserções) em cada uma |
| `php artisan test --filter=ConcurrencyHttpTest`, três vezes | 3 passaram (218 asserções) em cada uma |
| `node qa/screens.mjs public` | 43 telas em 375, 768 e 1440 px, sem falha |
| `node qa/screens.mjs panel` | 73 telas em 375, 768 e 1440 px, sem falha |
| `node qa/contrast.mjs` | saída 0, todos os pares passam |
| `vendor/bin/pint --test` | passou |
| Jornada do dono, três larguras | 96 conferências, 0 falhas |
| Roteiro de isolamento entre dois negócios | 0 falhas |

## Critérios

A coluna de evidência junta as quatro rodadas. A quarta repetiu, nas telas novas: 1, 3 a 9, 14 (limite da reserva), 16 a 22, 24, 26, 32 e 33 no navegador, em parte; a suíte inteira; e os roteiros de tela, teclado e página. Só valem por rodada anterior o CEP real (34) e, no navegador, prazo vencido (6), link de senha (14), troca de fuso (22), id e página trocados (27) e pedido forjado de visitante (31), que a suíte também cobre.

"Navegador" é o roteiro no produto rodando. Nome terminado em `Test` é teste da suíte.

| Nº | Resultado | Evidência | Não testado |
|---|---|---|---|
| 1 | passou | Navegador e `curl`: 200 na página inicial, em `studio-demo` e em `oficina-demo`; `nao-existe` responde 302 para a página inicial, com a porta. Sem MySQL, S3, SMTP ou chave do Google | a porta 8000 em si |
| 2 | passou | `composer test` sem `.env`. Só migrada: papéis presentes, `admin:create` com saída 0, 1 usuário e 0 negócios. Cadastro: `RegisterTest` em banco só migrado | envio final do cadastro no navegador |
| 3 | passou | Navegador, com e sem preferência. `BookingTest` para a etapa que some com um profissional só | |
| 4 | passou | `AvailabilityTest`, `BookingTest`. Navegador: expediente, folga, bloqueio e reserva tiram o horário | |
| 5 | passou | Navegador e e-mails gravados pela fila, com link, hora e fuso. `NoticesTest`, `ReminderTest` | |
| 6 | passou | Navegador: remarca, cancela, o horário volta; procedimento e profissional desativados. Com o prazo vencido, os botões somem e o servidor recusa quem já estava com a página aberta. `RescheduleTest`, `CancelTest` | |
| 7 | passou | Navegador: token alterado, reserva inexistente e link em outro negócio respondem 404 | |
| 8 | passou | `qa/screens.mjs public` e `qa/keyboard.mjs`. Nenhuma página bloqueia o zoom na `viewport` | zoom com os dedos em celular |
| 9 | passou no SQLite e no MySQL 8.4 do CI | `ConcurrencyHttpTest` com 80 pedidos simultâneos, de novo na terceira rodada. Navegador: dois celulares confirmam juntos e um só leva | |
| 10 | passou no SQLite e no MySQL 8.4 do CI | `ConcurrencyHttpTest` e `RescheduleTest` | |
| 11 | passou | `BookingTest`, `RescheduleTest` | |
| 12 | passou | `BookingTest` | |
| 13 | passou | `RegisterTest`. Navegador: fuso preenchido, `www`, `admin`, `api`, `app` e `mail` recusados, repetido recusado | envio final no navegador e cadastro com a rede desligada |
| 14 | passou | Navegador: 5 recusas e a 6ª pede espera; 10 reservas e a 11ª pede espera; resposta igual com e sem conta; link de senha vale uma vez. `BookingLimitTest` para o proxy | proxy de verdade |
| 15 | passou | Só migrada: sem botão e 404 na rota. `GoogleTest` com o Google simulado, incluindo a senha que deixa de valer em conta não confirmada | login com o Google de verdade |
| 16 | passou | Navegador e `ProceduresTest`. Nome repetido entre negócios: `CatalogTest` | |
| 17 | passou | Navegador, `ProfessionalsTest`, `WorkHoursTest` | |
| 18 | passou | Navegador e `TimeOffTest` | |
| 19 | passou | Navegador e `BlocksTest` | |
| 20 | passou | Navegador e `AgendaTest` | |
| 21 | passou | Navegador, banco conferido depois da exclusão, `CustomersTest` | |
| 22 | passou | Navegador: grade de 60 minutos e troca para Manaus sem mover a reserva. `BusinessRulesTest` | |
| 23 | passou | Navegador e `ProductsTest` | |
| 24 | passou | Seis tipos de e-mail na fila. Dois `bookings:remind` juntos: um só lembrete. `ReminderInTwoProcessesTest` | |
| 25 | passou | `queue:work` real, com SMTP em porta fechada e depois com um servidor SMTP local. A falha não desfez reserva. `QueueTest` | provedor de SMTP real |
| 26 | passou | Navegador: 12 rotas do painel respondem 403 para o dono do outro negócio e a reserva de id 1, 404. `AccessTest` | |
| 27 | passou | Navegador: id trocado responde 404 e página repetida em outro negócio, 403; banco igual antes e depois. `CompletenessTest` | |
| 28 | passou | `LivewireTenancyHttpTest` | |
| 29 | passou | `FailClosedTest` | |
| 30 | passou | Navegador: token usado de novo volta ao login. `LoginTest` para o minuto e o subdomínio | |
| 31 | passou | Navegador: visitante recebe 403. `PanelTest` | |
| 32 | passou | Navegador: logo em disco local; caminho adivinhado responde 403 e a pasta, 404. O endereço exato do logo abre em qualquer subdomínio: a imagem é pública e o nome do arquivo tem 40 caracteres sorteados | S3 |
| 33 | passou | Navegador: negócio em Manaus, aparelho em Tóquio; 09:00 na tela e no e-mail, 13:00 UTC no banco. `TimezoneTest` para o horário de verão | |
| 34 | passou | `qa/screens.mjs` reprova pedido a outro domínio. CEP real preencheu o endereço; `PanelTest` cobre a falha | |
| 35 | passou | `qa/screens.mjs`: 120 telas no axe. `qa/contrast.mjs`. Oito avisos moderados por largura, só em e-mails | leitor de tela |
| 36 | passou | 120 telas em três larguras em `docs/evidencias/design/`. As folhas de imagens foram abertas; delas saíram os defeitos abaixo | |
| 37 | passou | `LicensesTest` | |
| 38 | passou | `ProductNameTest`. Navegador com `APP_NAME=Horamarca`: título, topo e rodapé | |
| 39 | passou | README seguido do zero até "Horário reservado", em 375 px. `README.en.md` existe | uma pessoa de fora seguindo o README |
| 40 | passou | `git grep` e texto dos vídeos sem caminho, usuário ou e-mail pessoal; mensagens de commit limpas | |
| 41 | passou | Arquivos presentes, `qa/site.mjs` sem falha nas duas rodadas, prints e vídeos do produto. CI ([51908486579](https://github.com/edsuuu/hourpeg/actions/runs/51908486579)) e publicação da página ([51896677260](https://github.com/edsuuu/hourpeg/actions/runs/51896677260)) | |

Sobre o critério 40: o repositório `hourpeg` começa num commit novo, sem o histórico em que as rodadas foram feitas.

## Não testado

- **Envio final do cadastro no navegador.** O formulário exige CPF ou CNPJ, e o roteiro não digita documento. Os dois negócios da instalação só migrada foram criados por comando, com os mesmos dados que o formulário grava, menos o documento. Falta uma pessoa enviar o formulário uma vez.
- S3, SMTP e Google de verdade.
- Servidor web e proxy de produção. Foi usado `php artisan serve`.
- Safari de verdade, celular físico, leitor de tela e Windows. WebKit e Firefox do Playwright abrem as 120 telas.

## Defeitos para o dev

Os defeitos 11 a 14 são da quarta rodada. Nenhum reprovava critério. Os passos e as imagens descrevem como era antes; a linha **Corrigido** diz a causa tratada e onde a volta do defeito reprova.

### 11. Salvar o expediente não mostra se deu certo

- **Passos:** entrar como dono, abrir Profissionais, Expediente, rolar até o fim e tocar em Salvar expediente. Depois, pôr em Domingo início 10:00 e fim 09:00 e salvar de novo.
- **Esperado:** "Expediente salvo." à vista e, no segundo caso, o erro à vista ou a tela levada até ele.
- **Obtido:** a tela não muda em nenhum dos dois casos, em 375 e em 1440 px. O aviso e o erro ficam lá em cima, fora da vista. Quem errou pensa que salvou. Regras faz o mesmo em 375 x 740 px (o aviso para 44 px acima da borda); em 375 x 812 e 1440 px ele aparece.
- **Também:** salvando pelo teclado, o foco sai do botão e cai no começo da página, nas duas telas.
- **Onde:** o aviso vem de `resources/views/livewire/agenda/feedback.blade.php`, incluído no alto de sete telas; expediente e regras têm o botão no fim. `qa/screens.mjs` fotografa a página inteira e por isso não reprova.
- **Corrigido:** o Livewire desliga o botão ao enviar, e o foco dele se perdia. Toda gravação da agenda agora leva o foco e a tela ao aviso ou ao primeiro campo recusado (`InteractsWithAgenda` e `resources/js/app.js`), nas sete telas que usam o aviso. Em Expediente e Regras o aviso fica logo acima do botão, e o Tab seguinte volta a ele. As telas `work-hours-saved`, `work-hours-error` e `rules-saved` e o roteiro de teclado reprovam a volta.

### 12. A semana não mostra a folga

- **Passos:** cadastrar folga de um profissional em 28/12 e do negócio todo em 31/12 e 01/01. Abrir a Agenda em Semana.
- **Esperado:** a folga escrita no dia dela, como na visão de dia.
- **Obtido:** a semana mostra reserva e bloqueio e não diz nada da folga. O dia parece livre.
- **Corrigido:** a semana usa a mesma conta de folga da visão de dia e escreve "Folga" abaixo da data, também em dia sem reserva. `AgendaTest` e a tela `agenda-week-day-off` reprovam a volta.

### 13. "O horário está livre" em dia de folga

- **Passos:** com folga no dia, abrir uma reserva desse dia pela Agenda e cancelar.
- **Esperado:** "Reserva cancelada.", sem dizer que o horário ficou livre.
- **Obtido:** "Reserva cancelada. O horário está livre.", mas a folga continua e ninguém pode reservar.
- **Onde:** texto fixo em `app/Livewire/Agenda/BookingDetails.php`.
- **Corrigido:** o texto é só "Reserva cancelada." em qualquer dia. `AgendaTest` reprova a volta.

### 14. Três detalhes pequenos

- **Folha com nome genérico para o leitor de tela.** Criar procedimento e Editar página se anunciam como "Edição", enquanto o título diz outra coisa (`resources/views/livewire/modal.blade.php`). Nova folga e Novo bloqueio usam o próprio título.
- **Folga de um dia só** aparece como "28 dez 2026 a 28 dez 2026".
- **Os donos de exemplo de `qa/scenario.php` são sorteados,** em inglês ("Ms. Jennyfer Langworth"). As imagens que mostram o nome mudam a cada execução.
- **Corrigido:** toda folha tira o nome do próprio título, o que também acertou "Editar profissional", que se anunciava como "Novo profissional"; a folga de um dia mostra uma data só; cada negócio de `qa/scenario.php` tem um dono com nome fixo.

Os defeitos 0 a 10 foram corrigidos na rodada das telas e conferidos na quarta. Os passos e as imagens descrevem como era antes; a linha **Corrigido** diz a causa tratada e onde a volta do defeito reprova. As imagens de `docs/evidencias/design/` já mostram as telas novas.

### 0. A página e o painel não seguem a direção de arte do dono

- **Passos:** abrir `site/index.html` em 1440 px e, no produto, entrar como dono e abrir a Agenda.
- **Esperado:** o que pede a ficha deste projeto no `DESIGN.md` do programa. Na página, uma coluna de celular no centro, com a régua de horas na margem, em que o visitante marca um horário. No painel, a agenda do dia como tela inicial, sem barra lateral, com quatro abas (Hoje, Agenda, Clientes, Negócio), embaixo no celular e no alto no computador.
- **Obtido:** a página tem o título "Agendamento", dois botões e três telas dentro de um vídeo, os três na lista do que sai. O painel tem barra lateral escura, abre em "Hoje" com contadores e lista, e a faixa "Carregando" continua por cima da agenda.
- **Consequência:** refeitas as telas, os prints, o vídeo e `docs/evidencias/design/` precisam ser gravados de novo.
- **Corrigido:** a página virou a tela do cliente, em que o visitante marca um horário (`site/`), e o painel virou a agenda com quatro abas, sem barra lateral. `qa/site.mjs` faz a reserva em toda execução.

### 1. Depois de confirmar, o celular esconde "Horário reservado"

- **Passos:** em 375 x 740 px, abrir `/c/agendar`, escolher serviço, profissional, dia e horário, preencher e tocar em Confirmar.
- **Esperado:** a tela abre no topo, com "Horário reservado" e a hora.
- **Obtido:** a tela rola até "Guarde o link da reserva". O título e a hora somem. Na terceira rodada aconteceu nas cinco tentativas no Chrome, com toque: título de 111 a 224 px acima da borda em 375 x 667, 740 e 812 px, com e sem movimento reduzido. Na segunda, também em WebKit e Firefox, em 320 e 375 px.
- **Onde:** `resources/views/components/step.blade.php` põe o foco no título da etapa, e o navegador rola até ele. `qa/record.mjs` volta ao topo antes de fotografar, por isso os prints não mostram o defeito.
- **Corrigido:** a etapa recebe o foco sem rolar e a tela volta ao topo (`resources/views/components/step.blade.php`). A tela `public-confirmed` de `qa/screens.mjs` reprova se o título ou a hora saem da vista. `qa/record.mjs` não rola mais a tela.

### 2. "Editar página" exige o endereço inteiro sem avisar

- **Passos:** entrar como dono de um negócio de demonstração, abrir a página pública, tocar em Editar página, escolher só um logo e salvar.
- **Esperado:** salvar o logo, ou ver antes quais campos são obrigatórios.
- **Obtido:** nada é salvo. O navegador pede título, descrição, CEP, rua, número, bairro, cidade e estado, um por vez. Nenhum campo está marcado como obrigatório, nem o complemento como opcional.
- **Corrigido:** o formulário diz "Preencha o que não está marcado como opcional" e marca cada campo opcional, inclusive o logo e o complemento.

### 3. Expediente desalinhado em 768 px

- **Passos:** entrar como dono, abrir Profissionais, Expediente, com a janela em 768 px.
- **Esperado:** os quatro campos de cada dia na mesma linha.
- **Obtido:** o rótulo de "Início" quebra em duas linhas e o de "Fim" não. Os campos de início ficam mais baixos em todos os dias.
- **Onde:** `resources/views/livewire/agenda/work-hours.blade.php`, imagem `panel-work-hours-768.png`.
- **Corrigido:** entre 768 e 1023 px o nome do dia ocupa a linha de cima, e os quatro campos ficam numa linha só, com rótulo inteiro.

### 4. Faixa "Carregando" cobre o topo

- **Passos:** abrir a agenda e trocar de dia com a rede lenta.
- **Esperado:** o aviso não cobre conteúdo.
- **Obtido:** a faixa cobre o nome do produto e, em 375 e 768 px, parte do botão Menu.
- **Imagens:** `panel-agenda-loading-*.png`, `access-login-loading-*.png`.
- **Corrigido:** "Carregando" tem um lugar reservado na faixa do topo, no fluxo. `qa/inspect.mjs` reprova controle coberto e aviso repetido em qualquer tela.

### 5. E-mail parte no meio da palavra em Usuários, em 1440 px

- **Passos:** entrar como administrador e abrir Usuários.
- **Esperado:** o e-mail inteiro numa linha, porque sobra espaço na coluna Negócio.
- **Obtido:** `dono@studio.exam` numa linha e `ple` na outra.
- **Imagem:** `panel-admin-users-1440.png`. Com dados longos, a lista de clientes faz o mesmo (`panel-customers-many-1440.png`).
- **Corrigido:** nas tabelas só nome e categoria quebram linha. No celular a coluna do rótulo ficou mais estreita; um e-mail maior que a tela ainda quebra.

### 6. Botão "Ver usuários" em duas linhas, em 1440 px

- **Passos:** entrar como administrador e abrir Negócios, com um negócio de nome longo na lista.
- **Esperado:** texto do botão em uma linha.
- **Obtido:** "Ver" em cima e "usuários" embaixo em todas as linhas. Só com nomes curtos não acontece.
- **Imagem:** `panel-admin-businesses-1440.png`.
- **Corrigido:** o botão não quebra linha (`resources/views/components/button.blade.php`).

### 7. Preço e telefone partidos em duas linhas

- **Passos:** abrir Procedimentos e Clientes com nomes longos, em 1440 px.
- **Esperado:** valor e telefone sem quebra.
- **Obtido:** `R$` numa linha e `1.050,50` na outra; `(92) 90000-` e `0001`. O telefone também quebra na agenda em 375 px.
- **Imagens:** `panel-procedures-many-1440.png`, `panel-customers-many-1440.png`.
- **Corrigido:** preço e telefone não quebram linha, nas tabelas e na agenda.

### 8. Aviso de falta de conexão aparece duas vezes

- **Passos:** abrir Criar procedimento em 768 ou 1440 px, desligar a rede e salvar.
- **Esperado:** um aviso, dentro do painel lateral.
- **Obtido:** o mesmo aviso também aparece atrás, cortado pelo painel.
- **Imagens:** `panel-drawer-offline-768.png` e `panel-drawer-offline-1440.png`.
- **Corrigido:** o aviso é um elemento só, posto logo depois do que a pessoa tocou, dentro da folha quando ela está aberta (`resources/js/app.js`). `qa/inspect.mjs` conta os avisos na página inteira.

### 9. Começo do vídeo de celular sem margem na agenda

- **Passos:** abrir `site/assets/demo-narrow.mp4` no primeiro quadro.
- **Esperado:** a mesma margem lateral dos quadros seguintes.
- **Obtido:** nome e horas encostam na borda desde o primeiro quadro; a margem só fica certa quando a reserva nova entra na agenda. Aos 5 segundos ainda está errada.
- **Onde:** provavelmente o recorte da agenda em `qa/record.mjs`. A causa não foi investigada.
- **Corrigido:** o vídeo com esse recorte deixou de existir. O novo mostra a tela inteira do celular, e a agenda é imagem da janela inteira.

### 10. `qa/site.mjs` passa sem conferir nada quando o navegador não existe

- **Passos:** rodar `node qa/site.mjs navegador-errado`.
- **Esperado:** erro, com a lista de navegadores aceitos, como `qa/screens.mjs` faz com o grupo.
- **Obtido:** "0 aberturas de site/ em  sem falha." e saída 0.
- **Corrigido:** parâmetro desconhecido sai com 1 e lista os aceitos, em todos os roteiros (`selection()`, em `qa/server.mjs`).
