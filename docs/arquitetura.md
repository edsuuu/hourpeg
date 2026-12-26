# Arquitetura

Continuação do projeto existente. Nada é reescrito sem motivo listado aqui. As versões foram conferidas no Packagist e no npm em 23/12/2026, e o protótipo da seção 7 rodou nelas.

## 1. Base

| Peça | Hoje | v1 | Motivo |
|---|---|---|---|
| PHP | `^8.3`, `config.platform.php` 8.3.0 | `^8.4`, `config.platform.php` 8.4.0 | O Laravel só aplica `transaction_mode` do SQLite a partir do 8.4 (D6) |
| Laravel | 12.46 | 13.x (13.49) | O 12 deixa de receber correção de segurança em 24/02/2027 |
| Livewire | 3.7 | 4.4 | Acompanha o Laravel 13; a rota de atualização mudou de lugar (D3) |
| stancl/tenancy | 3.9 | 3.10 | Primeira da série 3 que aceita Laravel 13 |
| spatie/laravel-permission | 6.24 | 6.25 | Já aceita Laravel 13; ficar na série 6 mantém a migration existente |
| laravel/tinker | `^2.10.1` (2.11) | `^3.0` | A série 2 para no Laravel 12 |
| laravellegends/pt-br-validator | `^12.0` (12.2) | `^13.0` | A série 12 para no Laravel 12 |
| owen-it/laravel-auditing, laravel/socialite, log-viewer, blade-heroicons | | última da série atual | Aceitam Laravel 13 sem trocar de série |
| Banco | MySQL obrigatório | SQLite por padrão, MySQL 8.4 por variável | Rodar local sem servidor de banco |
| Arquivos | S3 obrigatório | disco `public` local, S3 por variável | Rodar local sem S3 |
| Front | Tailwind 4, Vite 6, Alpine do Livewire | Tailwind 4.3, Vite 8, laravel-vite-plugin 3 | Versões do esqueleto do Laravel 13 |
| Saem | `jenssegers/agent` (sem versão desde 2020), `lucascudo/laravel-pt-br-localization` (GPL-3.0), `barryvdh/laravel-debugbar` (a série 3 para no Laravel 12 e o código não usa; sai junto `DEBUGBAR_ENABLED` do `.env.example`), `axios`, `pnpm-lock.yaml`, Font Awesome, Google Fonts, Chart.js e pravatar por CDN | | Licença, abandono e pedido a terceiros |

## 2. Módulos

```
app/
  Domain/Scheduling/     PHP puro, só Carbon. Sem Eloquent, sem request.
    Rules.php            fuso, grade, antecedência, janela, prazo; ticks de 5 min
    Availability.php     expediente + folgas + ocupados + regras -> horários livres
  Actions/               casos de uso que gravam. Único lugar que toca booking_slots.
    ReserveTime.php      reserva e bloqueio
    RescheduleBooking.php
    CancelBooking.php
    RemindBookings.php
  Models/                Eloquent. Todo model de negócio usa Concerns/TenantOwned.
  Livewire/              telas. Validam entrada, chamam Action, mostram resultado.
    Clients/             público: Schedule (agendar), ManageBooking (remarcar, cancelar)
    Agenda/              painel novo: agenda, profissionais, expediente, folgas, bloqueios, clientes, regras
    Catalog/, Tenants/, Users/, Profile/, Auth/   o que já existe
  Http/Middleware/
    TenancyOnTenantHost.php       identifica o negócio também nas rotas do Livewire
    EnsureUserBelongsToTenant.php usuário logado só no subdomínio do próprio negócio
  Console/Commands/
    CreateAdmin.php      admin:create, o primeiro administrador da instalação
  Mail/                  um Mailable por aviso
routes/
  web.php                domínio central: landing, acesso, administração
  tenant.php             grupo do subdomínio; carrega os três arquivos abaixo
  tenant/public.php     página do negócio, agendar, gerir reserva
  tenant/panel.php      telas que já existem
  tenant/agenda.php      telas novas do painel
```

A regra de dependência: `Domain` não importa nada de `Illuminate`. `Actions` usa `Domain` e `Models`. `Livewire` usa `Actions` e nunca escreve em `bookings` ou `booking_slots` direto. Não há interface com uma implementação só.

## 3. Dados

Um banco. Toda tabela de negócio tem `tenant_id` (texto, chave para `tenants.id`, apaga em cascata). Datas e horas em UTC.

| Tabela | Colunas que importam | Garantia no banco |
|---|---|---|
| `tenants` (existe) | regras em `data`: `timezone`, `slot_interval`, `min_notice_minutes`, `max_advance_days`, `cancel_until_hours`, gravadas no cadastro com os valores iniciais abaixo | |
| `users` (existe) | `tenant_id` nulo = administração central | |
| `procedure_categories`, `product_categories` | `name` | único `(tenant_id, name)` |
| `procedures` | `name`, `description`, `price`, `duration_minutes`, `active`, `procedure_category_id` | único `(tenant_id, name)`; categoria apagada vira nulo |
| `products` | `name`, `price`, `quantity`, `product_category_id` | único `(tenant_id, name)` |
| `professionals` | `name`, `email`, `active` | nunca apagado, só desativado |
| `procedure_professional` | `procedure_id`, `professional_id` | chave primária nas duas |
| `work_hours` | `professional_id`, `weekday` 0 a 6, `starts`, `ends`, em múltiplos de 5 minutos | único `(professional_id, weekday, starts)` |
| `time_off` | `professional_id` nulo = negócio todo, `starts_on`, `ends_on`, `reason` | |
| `customers` | `name`, `phone`, `email` em minúsculas | único `(tenant_id, email)` |
| `bookings` | `id` em ULID, `professional_id`, `procedure_id`, `customer_id`, `kind` (reserva ou bloqueio), `status`, `starts_at`, `ends_at`, cópias `procedure_name`, `price`, `customer_name`, `customer_phone`, `customer_email`, `note`, `cancelled_at`, `cancelled_by`, `reminded_at` | `professional_id` e `procedure_id` recusam apagar (`restrictOnDelete`); `customer_id` vira nulo; índice `(professional_id, ends_at)` |
| `booking_slots` | `tenant_id`, `professional_id`, `slot_at`, `booking_id` | **chave primária `(professional_id, slot_at)`** |

As tabelas de procedimento e produto são citadas pelos models e pelas telas atuais, mas não têm migration: nascem agora, já com `tenant_id` no lugar de `business_id`.

**Regras iniciais.** O cadastro grava em `tenants.data`: `timezone` = `America/Sao_Paulo` (campo visível no cadastro e na tela de regras), `slot_interval` = 30, `min_notice_minutes` = 60, `max_advance_days` = 60, `cancel_until_hours` = 2. `Tenant::rules()` usa esses mesmos valores quando a chave falta, então nenhum negócio cai em UTC por omissão. O prazo de 2 horas deixa o cliente cancelar depois de receber o lembrete de 24 horas.

**Cliente e reserva.** `customers` é a ficha que o dono consulta. A reserva pública acha a ficha pelo e-mail ou cria uma (`firstOrCreate`) e nunca altera a que já existe; só o dono, logado, edita nome e telefone. O que vale para cada atendimento é a cópia na própria reserva: agenda, e-mails e histórico leem `customer_name`, `customer_phone` e `customer_email` de `bookings`. Duas pessoas que reservam com o mesmo e-mail ficam na mesma ficha, cada reserva com o seu nome. Excluir o cliente (só sem reserva futura) apaga a ficha, zera `customer_id` e limpa as três cópias nas reservas antigas dele, que passam a mostrar "Cliente removido"; horário, procedimento e preço ficam.

**Apagar e desativar.** Procedimento com qualquer reserva não é apagado: a chave recusa e a tela responde "este procedimento tem reservas; desative para parar de oferecer". Desativado, ele sai da página pública e as reservas feitas continuam valendo. A remarcação não consulta o procedimento: usa a duração gravada em `starts_at` e `ends_at` e as cópias de nome e preço, por isso aceita procedimento inativo. Profissional nunca é apagado. Desativado, não recebe reserva nova nem remarcação; a tela de desativar lista as reservas futuras dele, como na folga, e a página do cliente avisa que não há horário para remarcar e deixa cancelar. A v1 não apaga negócio: a recusa das chaves de `bookings` vale também dentro da cascata de `tenant_id`, então um apagar futuro precisa remover as reservas antes.

**Alinhamento.** A chave de `booking_slots` só impede sobreposição se todo início cair em múltiplo de 5 minutos (D5). Expediente, bloqueio e duração só aceitam múltiplos de 5, e `ReserveTime` e `RescheduleBooking` recusam início ou duração desalinhados antes de gravar.

## 4. Fluxo de uma reserva

1. O pedido chega em `slug.dominio`. `InitializeTenancyBySubdomain` acha o negócio. Subdomínio desconhecido volta para `APP_URL`, com esquema e porta.
2. `Clients\Schedule` monta os horários: lê expediente, folgas e ocupados do profissional e chama `Availability::slots()`. A tela e a gravação usam o mesmo método, então a tela não oferece o que a gravação recusa.
3. Ao confirmar, a tela valida os dados, confere o limite de tentativas por negócio e IP (D21) e chama `ReserveTime::booking()`.
4. `ReserveTime`, dentro de uma transação: trava a linha do profissional, recusa início fora de múltiplo de 5 minutos, recalcula os horários livres e recusa o que não estiver na lista, acha o cliente pelo e-mail ou cria um, sem alterar o que já existe (D22), grava `bookings` com a cópia do nome, do telefone e do e-mail digitados e uma linha em `booking_slots` para cada 5 minutos ocupados, em ordem crescente.
5. Se outro pedido gravou primeiro qualquer um desses 5 minutos, a chave primária recusa, a transação desfaz tudo e a tela mostra "esse horário acabou de ser reservado" com os horários atualizados.
6. Depois do commit, os e-mails entram na fila. O worker identifica o negócio pelo próprio job (D12). O Mailable leva a reserva, nunca o link: o link de gestão é derivado ao montar o e-mail (D10), sempre com `tenant_route`.

Remarcar apaga os intervalos da reserva e grava os novos na mesma transação: se o novo horário já foi tomado, a transação desfaz e o horário antigo fica como estava. A remarcação mantém profissional e duração, não exige procedimento ativo e recusa profissional desativado (seção 3). Cancelar apaga os intervalos e marca `status`. Bloqueio usa o mesmo `ReserveTime`, com `kind = bloqueio`.

O lembrete roda a cada 5 minutos pelo agendador: para cada negócio, um `UPDATE` marca `reminded_at` nas reservas que começam nas próximas 24 horas e ainda não foram avisadas; só a linha que o `UPDATE` alterou gera e-mail, com o mesmo link de gestão da confirmação.

## 5. Decisões

| # | Decisão | Alternativa | Motivo |
|---|---|---|---|
| D1 | Continuar o código e subir a base para Laravel 13 e Livewire 4 | Ficar no Laravel 12 e Livewire 3 | O 12 perde correção de segurança dois meses depois desta rodada. O `composer.json` atual não resolve com o 13: `barryvdh/laravel-debugbar ^3.14` e `laravel/tinker ^2.10.1` param no 12, e o `pt-br-validator` só aceita o 13 na série 13. Com as trocas da seção 1, a resolução e a instalação passaram na revisão do plano: Laravel 13.49.0, Livewire 4.4.13, tenancy 3.10.1, permission 6.25.0 e pt-br-validator 13.0.0. As telas que mudam com o Livewire 4 seriam mexidas de qualquer forma, porque estão quebradas (seção 8) |
| D2 | Um banco com `tenant_id` e trait `TenantOwned` | Um banco por negócio, com o bootstrapper do stancl | O código existente já é de banco único: `users.tenant_id`, e os jobs de criar banco estão comentados. Banco por negócio exige permissão de criar banco no MySQL e um arquivo por negócio no SQLite. O custo, isolamento por escopo, é pago com D3, D4 e os testes dos critérios 26 a 32 |
| D3 | A rota de atualização do Livewire passa por `TenancyOnTenantHost` | Recurso `UniversalRoutes` do stancl | Sem nada, o pedido Livewire no subdomínio roda sem negócio e enxerga tudo (reproduzido, seção 7). O `UniversalRoutes` exige um grupo de middleware registrado à mão e troca o `$onFail` que o projeto já usa para redirecionar subdomínio desconhecido |
| D4 | `TenantOwned` falha fechado: sem negócio identificado, a consulta não devolve linha e a criação lança erro | Só o `BelongsToTenant` do stancl | O escopo do pacote não filtra nada quando o negócio não foi identificado. Esquecer um middleware viraria vazamento silencioso. Comando e fila identificam o negócio com `$tenant->run()` |
| D5 | Sobreposição impedida pela chave primária `(professional_id, slot_at)`, em intervalos de 5 minutos UTC | Conferir com `SELECT` e depois gravar, com trava | Não existe trava de intervalo que valha igual no SQLite e no MySQL, e a conferência em PHP tem janela entre ler e gravar. A chave vale nos dois bancos, desde que todo início caia em múltiplo de 5 minutos: 30 minutos a partir de 09:03 e de 09:05 gravam 12 linhas sem recusa (reproduzido em SQLite na revisão do plano). Por isso expediente, bloqueio e duração só aceitam múltiplos de 5, e as Actions, únicas a gravar em `booking_slots`, recusam início desalinhado em vez de arredondar. Custo: 12 linhas por hora ocupada |
| D6 | SQLite com `journal_mode = WAL`, `busy_timeout = 5000` e `transaction_mode = IMMEDIATE` | Padrão do Laravel (`DEFERRED`) | Com `DEFERRED`, transação que lê e depois grava falha na hora com "database is locked": 4 erros 500 em 40 pedidos no protótipo. Com `IMMEDIATE`, zero |
| D7 | Remarcar troca os intervalos numa transação | Cancelar e reservar de novo | Em duas operações, outra pessoa pega o horário antigo entre uma e outra e o cliente fica sem nenhum |
| D8 | Banco em UTC, fuso por negócio, `app.timezone` fixo em UTC e `APP_TIMEZONE` fora do `.env` | Gravar hora local | Hora local grava instante errado quando o fuso do negócio muda e não ordena entre negócios |
| D9 | Folga é regra por data; bloqueio é ocupação em `booking_slots`, limitado a um dia | Tudo como ocupação | Um mês de folga seriam 8.640 linhas por profissional. Folga não precisa disputar com reserva: a tela mostra as reservas do período e o dono resolve. A trava do profissional na reserva e na criação da folga impede que as duas se cruzem no MySQL |
| D10 | Cliente sem conta; gere a reserva pelo link `r/{reserva}/{token}`, com `bookings.id` em ULID e token de 64 caracteres derivado: `hash_hmac('sha256', 'booking:{tenant_id}:{id}', APP_KEY)`, comparado com `hash_equals` | Conta de cliente; token aleatório guardado só como SHA-256; URL assinada do Laravel | Menos atrito no celular e nenhum cadastro para proteger. Com só o hash guardado, o servidor não sabe refazer o link, e o lembrete e a remarcação feita pelo dono sairiam sem ele. Derivado, todo e-mail monta o link na hora, a coluna `token_hash` não existe e nem a cópia do banco nem a tabela `jobs` entregam link. A URL assinada amarra a assinatura ao esquema e ao host do pedido e quebra atrás de proxy mal configurado. O ULID evita que o link mostre quantas reservas a instalação tem. Custo: trocar a `APP_KEY` invalida os links já enviados; o README avisa |
| D11 | Profissional é cadastro do negócio, sem login | Usuário com papel próprio | A v1 pede escolher profissional, não que ele entre no sistema |
| D12 | Fila em banco com `QueueTenancyBootstrapper`, o único bootstrapper ligado | Enviar e-mail no próprio pedido | SMTP lento ou fora do ar não segura nem derruba a reserva. O bootstrapper leva o negócio no job, e D4 obriga a isso |
| D13 | Papéis `central-admin` e `owner` com o spatie já instalado, criados em migration; o primeiro `central-admin` nasce por `php artisan admin:create`, que pergunta nome, e-mail e senha | Deduzir pelo `tenant_id` nulo; criar os papéis em seeder | Hoje qualquer usuário logado no domínio central abre a lista de negócios, e o visualizador de log libera todo mundo. Seeder não roda em produção: com o banco só migrado, o cadastro atribuiria um papel que não existe, o spatie lançaria exceção e a tela mostraria só "Ocorreu um erro"; e ninguém conseguiria ser `central-admin` |
| D14 | Google opcional: sem chave, some | Exigir a chave | Precisa funcionar sem ela. Com chave, sai o `stateless()`, que desligava a conferência do `state` |
| D15 | `lang/pt_BR` reescrito aqui, só com as chaves usadas | Manter o que está | Os cinco arquivos são idênticos, byte a byte, aos do `lucascudo/laravel-pt-br-localization` v3.0.4, GPL-3.0-or-later (conferido por `diff` com o repositório do pacote). MIT não pode levar esse texto |
| D16 | Nome do produto só em `config/app.php` e `APP_NAME` | Nome escrito nas telas | O nome vai mudar. README e `site/` citam o nome uma vez cada; a troca desses está em `docs/decisoes.md` |
| D17 | Regras do negócio em `tenants.data`, pela coluna virtual que o projeto já usa | Colunas novas | `title`, `since`, `description` e redes sociais já ficam ali. Nenhuma consulta filtra por essas regras |
| D18 | "Sem preferência" tenta os profissionais em ordem, do menos ocupado no dia para o mais | Obrigar a escolher | Com três profissionais o cliente teria que abrir um por um para achar horário |
| D19 | Rotas do subdomínio em três arquivos | Um arquivo | Tarefas paralelas não editam o mesmo arquivo |
| D20 | Fontes Gabarito e Inter pelo `@fontsource-variable`, empacotadas pelo Vite | Google Fonts por `@import`, como hoje | Sem pedido a terceiro; as duas são OFL-1.1, e a licença vai junto em `public/licenses/` |
| D21 | Limite de tentativas no cache em banco: reserva 10 por minuto por negócio e IP, com o valor em `config/booking.php` (`BOOKING_RATE_LIMIT`); login 5 por minuto por e-mail e IP. Proxies confiáveis em `TRUSTED_PROXIES`, vazio por padrão, lido por `config('app.trusted_proxies')` | Sem limite; valor fixo no código e chave só com o IP | A reserva sem conta manda e-mail para o endereço digitado; sem limite vira envio de spam. Com valor fixo, o limite barraria cerca de 70 dos 80 pedidos da prova de concorrência, que saem todos de 127.0.0.1: o servidor desse teste sobe com valor alto e o limite tem teste próprio. Sem o negócio na chave e sem proxy confiável, todos os clientes de todos os negócios atrás de um proxy reverso contariam como um IP só |
| D22 | A reserva guarda cópia de nome, telefone e e-mail; a reserva pública usa `firstOrCreate` pelo e-mail e nunca altera a ficha | Criar ou atualizar o cliente pelo e-mail | Sem login, quem souber o e-mail de outra pessoa reservaria com outro nome e trocaria o nome e o telefone de todas as reservas antigas dela. O dono ligaria para a pessoa errada |
| D23 | Procedimento com reserva e profissional não são apagados, só desativados; a remarcação usa a duração gravada na reserva | Apagar em cascata; zerar `procedure_id` | Em cascata, apagar "Corte" sumiria com as reservas futuras sem aviso. Com a remarcação presa ao procedimento ativo, desativar "Corte" tiraria do cliente a remarcação que o critério 6 promete |
| D24 | Negócio novo nasce com `America/Sao_Paulo` e as regras iniciais da seção 3, gravadas no cadastro | Cair no `app.timezone`, que é UTC (D8) | Em UTC, um salão em São Paulo que não abre a tela de regras perde os horários das 10h às 13h, recebe o lembrete 3 horas antes do previsto e lê "UTC" no e-mail |
| D25 | `TenancyOnTenantHost` entra na lista de prioridade de middleware, junto dos do stancl, e `EnsureUserBelongsToTenant` decide pelo host do pedido | Confiar na ordem em que a rota declara os middlewares | Na rota do Livewire, `['web', TenancyOnTenantHost]` roda o grupo `web` antes de o negócio ser identificado. Se a conferência do usuário tratar "sem negócio" como domínio central, a sessão de A passa no subdomínio de B em toda ação do Livewire; se for rígida, o painel inteiro responde 403 |

## 6. Segurança

- **Isolamento.** Três barreiras: middleware que identifica o negócio em toda rota do subdomínio e na rota do Livewire; `TenantOwned` que falha fechado; chaves e índices únicos por `tenant_id`. `TenancyOnTenantHost` tem prioridade sobre o grupo `web` (D25), então o negócio é identificado antes da sessão. `EnsureUserBelongsToTenant` decide pelo host: em domínio central, deixa passar; em qualquer outro host, responde 403 se o negócio não foi identificado ou se o usuário logado é de outro. Id vindo do navegador é sempre procurado pelo model com escopo, nunca por `DB::table`. Propriedade com id leva `#[Locked]`.
- **Painel lateral.** `Modal` aceita só os componentes de uma lista fixa, e cada formulário do painel confere login e negócio no `boot()`. Hoje ele monta qualquer componente pelo nome, com argumentos do navegador, inclusive para visitante.
- **Entrada entre domínios.** O token cifrado leva usuário, negócio e validade de 1 minuto, vale uma vez (`Cache::add`) e só no subdomínio do negócio do usuário.
- **Cliente.** Token de 256 bits derivado da `APP_KEY`, do negócio e do ULID da reserva (D10), comparado com `hash_equals`; nada dele fica no banco nem na fila. A reserva pública não lê nem altera ficha de cliente que já existe (D22). Nome, telefone e e-mail não vão para log nem para a auditoria.
- **Limites e proxy.** Os limites de reserva e de login contam o IP do cliente. Sem `TRUSTED_PROXIES`, nenhum cabeçalho `X-Forwarded-For` é aceito; o README explica quando preencher.
- **Administração.** Papéis criados em migration. `admin:create` pede a senha sem eco, nunca por argumento, e cria usuário com `tenant_id` nulo e papel `central-admin`.
- **Senhas.** Redefinição pelo `Password::broker()`, que consome o token. Trocar a senha encerra as outras sessões. A auditoria exclui `password` e `remember_token`.
- **Arquivos.** Logo em `logos/{tenant_id}/`, validado como imagem até 4 MB, servido pelo disco, sem a rota `image/{path}/{id}` que hoje entrega qualquer objeto do bucket sem login.
- **Log.** Visualizador de log só para `central-admin`.
- **Validação.** Toda entrada de formulário é validada no servidor, com unicidade por negócio. Horário escolhido é conferido de novo dentro da transação.
- **Seeder.** Usuários de demonstração só em ambiente `local`, com senha gerada e mostrada no terminal.

## 7. Protótipo

Rodado em 23/12/2026 numa pasta temporária, com Laravel 13.49, Livewire 4.4.13, stancl/tenancy 3.10.1, PHP 8.4 e SQLite em arquivo, servidor `php artisan serve` com 8 workers. Os arquivos saíram quando os testes da T1 os substituíram; estão no commit `2337cdf`, em `docs/prototipos/`.

| Pergunta | Como | Resultado |
|---|---|---|
| O pedido Livewire no subdomínio enxerga só o negócio? | `livewire-por-http.php` abre a página de cada negócio e chama uma ação pela rota de atualização, como o navegador | Sem ajuste: `tenant=NENHUM reservas=3` nos dois subdomínios, ou seja, vaza. Com `TenancyOnTenantHost`: `tenant-a reservas=2` e `tenant-b reservas=1` |
| A chave primária segura pedidos simultâneos? | `corrida.sh`: 60 pedidos em horários que se sobrepõem em cadeia para um profissional, mais 20 em outro negócio no mesmo horário, com `xargs -P 80` | Em 5 rodadas: 2 ou 3 `OK`, o resto `OCUPADO`, todos HTTP 200, 0 sobreposição, 0 reserva sem os 6 intervalos |
| Remarcar disputa bem com reserva nova? | `remarcar.sh`: 15 remarcações e 15 reservas novas para o mesmo horário, mais 10 remarcações para um horário ocupado | `DEFERRED`: 4 de 40 com erro 500, "database is locked". `IMMEDIATE`: 40 de 40 com 200 em 3 rodadas, 0 sobreposição, 0 intervalo fora da própria reserva |
| As versões novas instalam juntas? | `composer create-project` e `composer require`, num projeto novo | Instalou sem conflito. O `composer.json` do projeto só resolve depois das trocas da seção 1 (D1) |

Um detalhe que custou uma rodada: o `config/database.php` do Laravel 13 já traz `'transaction_mode' => 'DEFERRED'`. Acrescentar a chave em outra linha não muda nada, porque a última vence. Trocar o valor na linha existente.

MySQL 8.4: a suíte passa no CI, inclusive a disputa de 80 pedidos. Como a disputa pode terminar em deadlock, a transação tenta 3 vezes e grava os intervalos sempre em ordem crescente.

Não testado: o upgrade do código existente e o `QueueTenancyBootstrapper` sozinho.

## 8. Defeitos do código atual

Achados lendo o código. Todos entram no plano.

| # | Defeito | Efeito |
|---|---|---|
| B1 | `Procedures` e `Products` apontam para `Business`, que não existe; as telas usam `auth()->user()->business->id` | Catálogo quebra ao abrir |
| B2 | Não há migration de procedimentos, produtos e categorias | Idem |
| B3 | Componentes devolvem `livewire.scheduling.catalog.*` e as páginas chamam `<livewire:scheduling.catalog.*>` e `components.button-modal`, que não existem | Idem |
| B4 | `CompleteProfile`, `PlansProfile`, `CreateSegment` e `PlanSeeder` usam `Business`, `HoursWeeks`, `Segments`, `Plans` e `AddressService`, que não existem; o `PlanSeeder` cita a marca de um concorrente | Perfil quebra; código morto |
| B5 | Rota de atualização do Livewire sem identificação do negócio | Vazamento entre negócios assim que houver escopo automático |
| B6 | `Modal::openModal` monta qualquer componente com argumentos do navegador, e está no layout de visitante; `FormLinkTenant` aceita `tenantId` | Visitante edita os dados de qualquer negócio |
| B7 | Formulários do catálogo buscam e apagam por id sem filtrar o negócio; `Users` aceita `uuid` pela URL | Um negócio lê e apaga dado de outro |
| B8 | `authTenant` não confere o negócio do usuário nem o subdomínio, e o token vale várias vezes | Usuário de A entra no subdomínio de B |
| B9 | Google com `stateless()`, casando por e-mail ou `google_id`, e erro 500 sem chave | Entrada sem conferência de `state` |
| B10 | `viewLogViewer` devolve `true` para qualquer pessoa | Log exposto |
| B11 | `image/{path}/{id}` lê qualquer objeto do S3 sem login, e o logo só grava em S3 | Exposição de arquivos; não roda sem S3 |
| B12 | `app.js` cancela `touchmove` na página toda e traz WhatsApp e redes de um estúdio real | Celular não rola; dado de terceiro no código |
| B13 | `user-scalable=no` e `maximum-scale=1.0` nos layouts | Zoom bloqueado |
| B14 | Fontes, ícones, gráfico e avatar pedidos a CDNs; o avatar envia o id do usuário a terceiro | Privacidade; não funciona sem internet |
| B15 | Painel com números inventados (1.234 negócios, +12%) e menu com links sem destino | Tela falsa |
| B16 | "Esqueci a senha" diz se a conta existe; a redefinição não consome o token; login sem limite; cadastro valida o e-mail por DNS | Enumeração de contas, token reutilizável, cadastro falha sem internet |
| B17 | Unicidade conferida na tabela errada (`unique:products,name` em procedimento) e sem negócio | Nome de um negócio bloqueia o de outro |
| B18 | `.env.example` com `APP_URL` sem esquema, MySQL, `APP_TIMEZONE` e `DEBUGBAR_ENABLED`; `central_domains` fixo em `localhost`; `multi-tenant.conf` com caminho de outra máquina | Instalação não sobe como está |
| B19 | `DatabaseSeeder` cria contas com senha `123` em qualquer ambiente | Conta fraca em produção |
| B20 | Horário do negócio em `tenants.data`, um para o negócio todo | Substituído pelo expediente por profissional |
| B21 | Auditoria de `User` grava o hash da senha | Hash em tabela de auditoria |
| B22 | `lang/pt_BR` copiado de pacote GPL-3.0 | Impede licença MIT |
| B23 | `README.md`, `composer.json` e os testes são os do esqueleto do Laravel | Sem documentação nem teste |
| B24 | `.env.example` traz `GOOGLE_REDIRECT_URI=http://127.0.0.1:8000/auth/google/callback`, mas a rota é `oauth2/google/callback`, só no domínio central | Quem preenche a chave cai em endereço que não existe, e em `127.0.0.1` o cookie com o `state` não acompanha. O retorno passa a sair da rota e de `APP_URL`, e a variável some |
| B25 | `TenancyServiceProvider::buildCentralDomain` monta `http://localhost`, sem porta | `http://nao-existe.localhost:8000` redireciona para a porta 80 e o navegador mostra erro de conexão. O destino passa a ser `APP_URL` |

## 9. Falhas

| Falha | O que acontece |
|---|---|
| Dois pedidos no mesmo horário | Um grava; o outro recebe a mensagem e a lista atualizada |
| Banco ocupado por mais de 5 s | A tela pede para tentar de novo; nada fica gravado pela metade |
| Deadlock no MySQL | A transação tenta até 3 vezes; depois, mesma mensagem |
| SMTP fora do ar | A reserva vale. O job tenta 3 vezes e vai para `failed_jobs`. A tela de confirmação mostra o link de gestão, então o cliente não depende do e-mail |
| Worker da fila parado | E-mails esperam na tabela `jobs`. O README manda rodar `queue:work` e `schedule:work` |
| Consulta de CEP fora do ar | Os campos de endereço continuam editáveis e o formulário salva |
| Subdomínio que não existe | Redireciona para `APP_URL`, com esquema e porta |
| Limite de reservas atingido | A tela pede para esperar um minuto; nada é gravado e nenhum e-mail sai |
| Apagar procedimento com reserva | Recusado com mensagem, e a tela oferece desativar |
| Mesmo e-mail com outro nome | A reserva nova leva o nome novo; a ficha e as reservas antigas não mudam |
| Troca da `APP_KEY` | Os links de gestão já enviados deixam de valer; o README avisa antes |
| Clique duplo em confirmar | O botão desliga durante o pedido; depois do sucesso a tela já está na confirmação |
| Folga criada sobre reservas | As reservas ficam, e a tela lista cada uma para o dono decidir |
| Limite do SQLite | Um escritor por vez. Serve a instalação pequena; para mais carga, MySQL pela variável `DB_CONNECTION` |

## 10. Direção visual

A fonte é a ficha deste projeto no guia de design do programa. Marinho e azul. O exemplo vivo de cada componente está em `docs/design-system.html`.

**Uma coluna e uma régua.** O produto vende horário que não se sobrepõe, então tudo se mede em tempo. As telas do cliente são uma coluna de 420 px com a régua do dia na margem. O painel é a mesma régua com uma coluna por profissional. A página do projeto (`site/`) tem desenho próprio: o dia é um painel de furos, um a cada 5 minutos, e a reserva é um pino. Quem visita marca um horário e vê o segundo cliente ser recusado.

### Tokens

Em `resources/css/app.css`: claro em `@theme`, escuro em `prefers-color-scheme: dark`. `site/style.css` tem os dela, que não valem para o produto. O contraste de cada par é medido por `qa/contrast.mjs`.

| Token (`--color-`) | Claro | Escuro | Uso |
|---|---|---|---|
| `canvas` | `#F3F6FB` | `#071226` | Fundo da tela |
| `surface` | `#FFFFFF` | `#0C1D3B` | Campo, horário livre, faixa das abas |
| `tint` | `#E4EEFC` | `#14294D` | Fundo de quem está sob o cursor |
| `ink` | `#0B1A30` | `#EAF1FB` | Texto |
| `ink-soft` | `#44556E` | `#B7C6DE` | Texto secundário, borda de campo e contorno do trecho fechado |
| `line` | `#D3DDEB` | `#24395C` | Só divisória e hachura |
| `accent` | `#0A5FD6` | `#8DBDFB` | Ação, link, foco, horário escolhido |
| `on-accent` | `#FFFFFF` | `#04122B` | Texto sobre a ação |
| `booked` | `#043873` | `#2768BF` | Reserva na agenda |
| `on-booked` | `#FFFFFF` | `#FFFFFF` | Texto da reserva |
| `ok` | `#0B7A4B` | `#7EE0AE` | Confirmado |
| `ok-bg` | `#E3F6EC` | `#0C3326` | Fundo de confirmado |
| `warn` | `#8A5300` | `#FFD27A` | Prazo |
| `warn-bg` | `#FFF3D1` | `#3B2A08` | Fundo de prazo |
| `danger` | `#B3261E` | `#FFB4AB` | Erro, cancelar |
| `danger-bg` | `#FDECEA` | `#45171A` | Fundo de erro |
| `on-danger` | `#FFFFFF` | `#3A0A08` | Texto sobre cancelar |

- **Tipo.** Gabarito 700 em 22 px (nome), 28 px (pergunta da etapa) e 40 px (hora escolhida). Inter no resto, com 16 px em campo e parágrafo, para o iOS não dar zoom.
- **Medida.** Espaço em múltiplos de 4. Horário com 48 px de altura e raio 12. Na agenda, 15 minutos são 16 px no computador e 20 px no celular. Toque de 44 px ou mais no celular.
- **Cliente.** Uma decisão por tela, com o que já foi escolhido no topo. A ação vem depois do último campo, no fluxo.
- **Painel.** Quatro abas (Hoje, Agenda, Clientes, Negócio), no alto no computador e embaixo no celular. Sem barra lateral. Reserva, criar e editar abrem numa folha que sobe do rodapé.
- **Avisos.** "Carregando" e "Alteração salva." têm um lugar reservado só, na faixa do topo. O aviso de conexão entra no fluxo, logo depois do que a pessoa tocou. Nenhum cobre controle.
- **Movimento.** O bloco se encaixa na régua em 120 ms. O horário perdido recusa: 6 px para cada lado, duas vezes, em 240 ms. A folha sobe em 180 ms. Com `prefers-reduced-motion`, nada anima.
- **Ícones.** Só Heroicons, pelo `blade-heroicons`. Rede social do negócio é link com texto.
- **Estados.** Vazio, carregando, erro, sucesso, texto longo e muitos dados, com print em `docs/evidencias/design/`.

