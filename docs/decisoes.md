# Decisões

As decisões técnicas D1 a D25, com alternativa e motivo, estão em `docs/arquitetura.md`, seção 5. Aqui ficam as de produto e as que o time tomar depois. Uma linha por decisão, com data.

## 2026-12-23, planejamento

- **Continuar, não reescrever.** Ficam rotas, nomes de tabela e de classe, componentes Livewire e a cor marinho. Sobe a base de versões, entra o núcleo de agenda e saem os defeitos B1 a B25.
- **Nome provisório "Agendamento".** Trocado em 24/12/2026 por `multi-tenant` e em 25/12/2026 por `hourpeg`: ver o fim. No produto ele vive só em `config/app.php` e `APP_NAME`. Fora do produto aparece uma vez em cada um destes: título do `README.md`, título do `README.en.md`, `<title>` e `<h1>` de `site/index.html`, `name` e `description` do `composer.json`. Trocar o nome é mudar `APP_NAME` e esses pontos. O pedido do dono de 23/12 para rever nomes cita outros cinco projetos, não este.
- **Um profissional é um cadastro, sem login.** Login de profissional fica para depois da v1.
- **Cliente não cria conta.** Reserva com nome, telefone e e-mail e gere pelo link do e-mail.
- **Reserva pelo painel fica fora.** O dono marca pelo próprio link público.
- **Planos saem da tela.** A v1 não cobra, o model `Plans` nunca existiu e o texto do seeder citava a marca de um concorrente.
- **Produtos só são consertados.** Não entram na reserva.
- **Horário do negócio em `tenants.data` deixa de valer.** O expediente passa a ser por profissional. O que estava gravado em `days` e `hours` não é migrado: o projeto ainda não tem instalação em uso.
- **Aviso só por e-mail.** WhatsApp e SMS dependem de serviço pago.
- **MIT.** É SaaS, pela regra do programa. Só vale depois de `lang/pt_BR` ser reescrito (D15) e com a publicação saindo de um commit novo, porque o primeiro commit traz o texto GPL.
- **SQLite é o banco testado.** MySQL 8.4 é provado no CI; até lá o README diz "não testado".
- **Tema escuro fora da v1.** Desfeito em 24/12/2026: ver "página e painel na ficha de design", no fim.
- **Os arquivos de `docs/prototipos/` são ponto de partida da T1** e saem do repositório quando os testes dela existirem.

## 2026-12-23, revisão do plano

O plano foi reprovado com 13 pontos. Todos procedem e foram corrigidos em `objetivo.md`, `arquitetura.md` e `plano.md`. Abaixo, o que foi decidido em cada um e a parte da correção sugerida que não foi adotada, com o motivo.

- **Cliente por e-mail (D22).** A reserva guarda cópia de nome, telefone e e-mail, e a reserva pública nunca altera a ficha. Acrescentado: o dono edita nome e telefone na tela de clientes, senão a ficha nunca mais seria corrigida. Excluir o cliente limpa as cópias nas reservas antigas dele, porque quem pede exclusão quer o dado fora, não só a ficha.
- **Limite de tentativas (D21).** Valor em configuração, chave com negócio e IP, `TRUSTED_PROXIES` vazio por padrão, teste próprio do limite e a prova de concorrência afirmando que ninguém parou nele.
- **Licenças (CA37).** Reprova só pacote em que todas as licenças são GPL ou AGPL, incluindo os de desenvolvimento. Rejeitado manter `composer licenses` na Prova: um teste que lê o `composer.lock` cobre `require-dev`, não depende do Composer instalado e roda na suíte. O `@import` do Google Fonts sai na T2, não na T1, que já é a maior tarefa.
- **Base (D1).** `laravel/tinker ^3.0`, `pt-br-validator ^13.0`, `config.platform.php` 8.4.0. O debugbar sai em vez de subir para a série 4, que aceita o Laravel 13: o código não o usa e é uma dependência a menos.
- **Apagar e desativar (D23).** Procedimento com reserva e profissional só são desativados. Rejeitado estender ao profissional desativado a remarcação que o procedimento inativo ganhou: ele não tem mais expediente a oferecer. A página avisa e deixa cancelar, e trocar de profissional ao remarcar fica fora da v1.
- **Link do cliente (D10).** Token derivado com `hash_hmac`, sem `token_hash`. Rejeitada a URL assinada do Laravel: a assinatura cobre esquema e host do pedido e deixaria todos os links inválidos atrás de um proxy mal configurado. Rejeitado manter o token aleatório com `ShouldBeEncrypted`: lembrete e remarcação pelo dono continuariam sem link. `bookings.id` vira ULID para o link não mostrar a contagem de reservas.
- **Primeiro administrador (D13).** Papéis em migration e `php artisan admin:create`, com a senha perguntada sem eco e nunca passada por argumento.
- **Fuso inicial (D24).** `America/Sao_Paulo`, grade de 30 min, antecedência de 60 min, janela de 60 dias e prazo de cancelamento de 2 h, este último menor que as 24 h do lembrete para o cliente ainda poder cancelar depois de avisado.
- **Ordem dos middlewares (D25).** `TenancyOnTenantHost` na lista de prioridade e `EnsureUserBelongsToTenant` decidindo pelo host. Rejeitada a alternativa de reordenar só na rota do Livewire: a prioridade vale para qualquer rota que use os dois.
- **Provas paralelas.** Porta livre e banco por execução. Além do pedido: T5 e T6 também deixam de rodar a suíte inteira, porque dividem a pasta, e a suíte completa volta na T7. `CompletenessTest` passa a nascer na T5 em vez de ser escrito na T2 e ficar reprovando até a T3 terminar. T6 passa a depender também da T3.
- **Google e domínio central (B24, B25).** Rejeitado pôr os dois na T1: o retorno do Google fica na T2, dona do controlador, das rotas de acesso e de `config/services.php`. A T1 só tira `GOOGLE_REDIRECT_URI` do `.env.example` e faz o domínio central sair de `APP_URL`.
- **Alinhamento em 5 minutos (D5).** Expediente validado e início desalinhado recusado. Rejeitado arredondar para baixo: o fim também teria de ser arredondado para cima e a reserva ocuparia um horário que ninguém pediu.
- **Nome do produto (CA38).** A Prova da T7 troca o `git grep` por `ProductNameTest`. "Agendamento" como palavra comum pode ficar nos textos.
- **Achado ao conferir.** A Prova da T2 procurava `cdnjs` em todo `resources`, mas o Chart.js do painel inicial só sai na T5. A T2 deixa essa pasta fora da busca e a T5 passa a provar que não sobrou `cdnjs`.

## 2026-12-23, T1

- **Domínio central só por `APP_URL`.** `APP_BASE_DOMAIN` saiu: `tenancy.central_domains` e `app.base_domain` leem o host de `APP_URL`. Uma variável a menos para ficar em desacordo.
- **Servidor do teste HTTP é `php -S` com 8 workers, não `php artisan serve`.** É o mesmo servidor por baixo. Em `APP_ENV=testing` o Laravel não trata sinais, e o `artisan serve` morto deixava os workers vivos segurando a porta (aconteceu). Quem estender o teste usa `tests/Support/HttpServerTestCase.php`.
- **A suíte lê `.env.testing`.** O `phpunit.xml` só define `APP_ENV`. Variável do sistema, como `DB_CONNECTION=mysql` no CI, continua valendo mais que o arquivo. A chave dele é pública e só serve à suíte.
- **"Sem preferência" (D18) entrou na T1.** A lógica fica em `ReserveTime::bookingWithAnyone`; a T6 só edita views e não teria onde colocá-la.
- **Duas recusas.** `SlotTaken` quando o horário está ocupado; `DomainException` com o motivo no resto (fora da grade, desalinhado, folga, inativo). `SlotTaken` estende `DomainException`, então a tela trata as duas no mesmo lugar.
- **Valores gravados em inglês.** `bookings.kind` é `booking` ou `block`; `status` é `confirmed` ou `cancelled`. As constantes ficam em `Booking`.
- **A etapa do dia lista só dias com horário livre.** Calcula a janela inteira a cada visita à etapa; o limite está marcado com `ponytail:` em `Schedule::days`.
- **Folga sem cast de data.** No SQLite o cast grava a hora junto e a comparação com o dia falha. `starts_on` e `ends_on` são texto `AAAA-MM-DD`.
- **Valores fora das mensagens de erro do banco.** `mask_bindings_in_exception_messages` ligado, porque a mensagem levaria nome, telefone e e-mail para o log.
- **`config/livewire.php` apagado.** Era o arquivo da versão 3 com os valores padrão; o pacote completa o que falta.
- **Profissional escolhido nunca é trocado em silêncio.** Quando só um profissional faz o procedimento, o id dele fica guardado na escolha do procedimento. Se ele for desativado ou deixar de fazer o procedimento antes da confirmação, a reserva é recusada e a tela volta para "Com quem?", mesmo que sobre um só. A correção sugerida na revisão (usar o único profissional apenas quando ninguém foi escolhido) deixava passar a troca quando o único mostrado no resumo saía e outro entrava.
- **"Voltar" segue as etapas que a pessoa viu.** Com um profissional só, volta do dia para o procedimento. Em "Com quem?", volta sempre para o procedimento, mesmo com dia já escolhido.

## 2026-12-23, T3

- **Reservas atingidas ficam sempre à vista.** Profissional desativado e folga listam as reservas futuras enquanto existirem, não num aviso de uma vez só. A desativação grava antes de listar, então nenhuma reserva entra no meio.
- **Bloqueio pode ser removido.** O plano não pedia, mas sem isso um bloqueio digitado errado prenderia o horário até a T5. `RemoveBlock` apaga a linha e a chave estrangeira leva os intervalos.
- **Telas da agenda conferem login e negócio no próprio `InteractsWithAgenda`.** Não usam a `InteractsWithTenant` da T2, para a T3 não depender de tarefa que rodou em paralelo.
- **Navegação própria nas telas da T3** (`scheduling/agenda/nav`). O menu lateral é da T7, que também inclui no `Modal` o que levar para o painel lateral.
- **Expediente tem página própria** (`profissionais/{id}/expediente`). Dia em branco é dia sem atendimento, e salvar troca o expediente inteiro.
- **Folga e bloqueio no passado são recusados.** Bloqueio em horário que o relógio pula, no dia da mudança, também.

## 2026-12-23, T2

- **Negócio identificado em todo o grupo `web`.** `TenancyOnTenantHost` entra no começo do grupo, não só na rota do Livewire. Sem isso, sair da conta, enviar arquivo e abrir o log pelo subdomínio cairiam no 403 do `EnsureUserBelongsToTenant`.
- **Trocar a senha derruba as outras sessões.** `authenticateSessions()` no grupo `web`.
- **`roles.tenant_id` e `model_has_roles.tenant_id` ganharam valor padrão 0.** As duas colunas eram obrigatórias e o spatie não as preenche, então nenhum papel podia ser gravado. A correção está em `create_roles`, e não na migration antiga, para valer também em banco já migrado. As colunas ficam sem uso.
- **Administração por `Gate::authorize('administer')`.** Exige `tenant_id` nulo e papel `central-admin`. Vale para negócios, usuários e perfil no domínio central; o log usa a mesma regra.
- **Retorno do Google é caminho relativo em `config/services.php`.** O Socialite junta com `APP_URL`, e um teste compara com a rota `google.callback`. Conta existente só é ligada ao Google quando ele confirma o e-mail.
- **Entrada pelo subdomínio com chave de uso único.** Vale 60 segundos, só no negócio dela, e o uso é marcado no cache. Em mais de um servidor, o cache precisa ser compartilhado.
- **CPF e CNPJ gravados só com dígitos.** Com e sem pontuação passam a ser o mesmo cadastro.
- **Redefinição de senha responde antes de enviar.** O envio sai com `defer()`, para o tempo de resposta não dizer se a conta existe.
- **Horário de funcionamento saiu do "meu link".** Era gravado em texto e discordava do expediente da T3. Salvar a página também apagava o fuso e as regras; agora só toca nos campos dela.
- **Mapa e redes sociais são links comuns.** Nenhuma página pública carrega algo de fora. O painel inicial ainda carrega o Chart.js do cdnjs até a T5.
- **Logo no disco `public`, com URL relativa `/storage`.** Funciona em qualquer subdomínio. `LOGOS_DISK` troca o disco. `composer setup` cria o link da pasta.
- **CEP só ajuda a preencher.** Dois serviços em `config/services.php`, 3 segundos cada; se os dois falharem, a pessoa digita e salva.
- **Só procedimento tem "desativar".** Produto e categoria não têm reserva ligada; apagar a categoria deixa os itens sem categoria.
- **O evento do painel lateral leva `form`, não `component`.** O Livewire reserva esse nome para o destinatário, e o painel recebia o pedido sem saber o que abrir.
- **`lang/en` apagado.** O Laravel traz o próprio inglês. `lang/pt_BR` cobre só as regras em uso: regra nova pede linha nova.
- **Controles de enfeite removidos.** Filtros sem efeito, planos, situação inventada e fotos do pravatar saíram das telas tocadas; a página inicial ficou com título, texto e "Criar conta" até a T6.

## 2026-12-23, T4

- **Os avisos saem das Actions, não das telas.** `ReserveTime`, `RescheduleBooking` e `CancelBooking` chamam `SendBookingNotices` depois da transação. O painel (T5) usa `reschedule($booking, $startsAt, Booking::BY_BUSINESS)` e `cancel($booking, Booking::BY_BUSINESS)` e herda os e-mails.
- **O negócio não tem prazo, mas remarca dentro da mesma disponibilidade do cliente** (grade, antecedência, janela, expediente e folgas). A tela e a gravação continuam com um método só.
- **O prazo do link vale até o instante exato** de início menos N horas, inclusive.
- **Remarcar conta no mesmo limite de tentativas de reservar.** Cada remarcação manda e-mail para o endereço digitado; sem o limite, quem reservasse com o e-mail de outra pessoa encheria a caixa dela.
- **Aviso ao negócio vai para o dono** (`tenants.main_user_id`), com telefone e e-mail do cliente e sem o link dele.
- **Falha ao pôr o e-mail na fila não desfaz a reserva.** O log leva a classe da exceção, não a mensagem, que costuma repetir o endereço. No lembrete, `reminded_at` volta a nulo e o ciclo seguinte tenta de novo.
- **Remarcar zera `reminded_at`:** o horário novo tem o próprio lembrete. Reserva feita ou remarcada a menos de 24 h recebe o lembrete no ciclo seguinte, como descreve a seção 4 da arquitetura.
- **E-mail em HTML próprio,** sem os componentes Markdown do Laravel, que trazem texto em inglês.
- **`Professional::availability` aceita ignorar uma reserva,** para a remarcação oferecer horários que se cruzam com o atual.
- **Lembrete depende do agendador.** `composer dev` não o roda; a instalação precisa de `php artisan schedule:work` ou do cron, além do `queue:work`. O README (T8) documenta isso e o `BOOKING_RATE_LIMIT`.
- **Lembrete atrasado não sai.** O lembrete confere a reserva na hora do envio: cancelada, remarcada ou já começada não recebe. Sem isso, um worker parado por horas lembraria o cliente de um horário que ele cancelou.
- **Falha ao buscar o e-mail do dono não vira erro na tela.** A reserva já está gravada; o aviso do negócio se perde e o log registra.

## 2026-12-23, T5

- **Agenda por profissional em cartões.** `/agenda` mostra o dia ou a semana (de segunda a domingo), com dia, período e profissional no endereço. Reserva cancelada não aparece na agenda; fica no histórico do cliente e em `/agenda/{reserva}`.
- **A reserva tem página própria** (`/agenda/{reserva}`), aberta pela agenda, pelo painel inicial, pelo histórico do cliente e pelas listas de folga e de profissional desativado.
- **Remarcação do dono com o campo de data do navegador.** Não usa as parciais de dia e hora da página pública, que a T6 estava redesenhando. Vale a mesma disponibilidade, sem o prazo do cliente.
- **Reserva futura é a confirmada que ainda não terminou.** Enquanto houver uma, o cliente não é excluído. Depois, as cópias saem de todas as reservas dele, inclusive canceladas.
- **E-mail já na fila não é apagado junto com o cliente.** O endereço vai no job e, se o envio falhar 3 vezes, fica em `failed_jobs`.
- **Painel inicial:** reservas de hoje, o que falta atender, próximos 7 dias contando hoje e total de clientes. No domínio central, negócios, usuários e os 5 negócios mais recentes.
- **`CompletenessTest` confere que o componente é citado com `::class` em `tests/Feature/Isolation/`.** Ele reprovou as quatro telas de acesso, cobertas agora em `EntryTest`, fora da lista de arquivos do plano. Citar não prova o isolamento; a revisão do teste continua sendo de gente.

## 2026-12-23, T6

- **A régua do dia mostra o ocupado sem dizer de quem nem a que horas.** O cliente vê o bloco "Ocupado", a pausa e o trecho em que o serviço não cabe. O desenho vem de `App\Domain\Scheduling\Ruler`, com a mesma `Availability` que grava a reserva; por isso a tarefa mexeu também em `app/Livewire/Clients` e nos models.
- **Quem perde o horário vê a ficha virar bloco ocupado** (`lostTime`, travado contra alteração pelo navegador) e continua com os dados preenchidos.
- **Dias em calendário de mês,** a partir de hoje, no lugar da lista corrida.
- **A página do negócio lista os serviços, e cada um abre a reserva já escolhido** (`/c/agendar?procedimento=ID`). ID inválido, sem profissional ou de outro negócio cai na lista, sem erro.
- **Confirmação de cancelamento em `<dialog>` próprio,** no lugar da caixa do navegador.
- **A janela de cancelamento fecha assim que a pessoa confirma,** antes da resposta. Aberta, ela cobria o aviso de falha e deixava "Fechar" e "Recarregar" sem toque. O foco volta para "Cancelar reserva", e a falha ao gravar aparece junto desse botão, porque no topo ficava fora da tela em celular baixo.
- **Falha de pedido vira aviso na tela:** sem conexão, página vencida e erro do servidor. Antes, o Livewire abria uma janela de erro em inglês.
- **Nome do produto só no rodapé e no título** das páginas do negócio. O topo é do negócio.
- **Views publicadas do Laravel apagadas** (paginação e e-mail). Eram cópias antigas sem uso, e o cabeçalho do e-mail buscava um logotipo em laravel.com. Fica só o tema de cores.
- **Nomes antigos de cor continuam em `app.css` como apelidos** dos novos, porque o painel e o acesso ainda os usam. Saem na T7.
- **`docs/design-system.html` é gerado** por `npm run build && php qa/design-system.php`, com os componentes Blade e o CSS do produto. Editar o HTML à mão não adianta.
- **QA em quatro arquivos:** `server.mjs` sobe o produto com banco próprio, `scenario.php` cria os negócios inventados, `public.mjs` lista as telas, e `screens.mjs` e `a11y.mjs` as percorrem. A T7 acrescenta os grupos dela em `screensOf`. O Chrome instalado é usado sem janela.
- **Páginas de erro 403, 419, 429, 500 e 503 são conferidas a partir do HTML gerado,** não provocando cada erro. A 404 é aberta de verdade.
- **Alvo de 44 px não vale para e-mail,** em que o link fica dentro do texto.
- **Licenças das fontes em `public/licenses`,** servidas junto com elas.

## 2026-12-23, T7

- **Criar e editar abrem num `<dialog>` lateral** (`x-drawer`). Foco preso, Esc e volta do foco são do navegador, sem script próprio.
- **Profissionais, folgas, bloqueios e clientes não entraram na lista do `Modal`,** ao contrário do plano. O formulário continua no componente da tela, dentro do `x-drawer`: mesmo resultado, sem criar quatro componentes e sem reescrever os testes de isolamento. Expediente, regras e reserva continuam como páginas.
- **Menu agrupado só com o que existe,** em coluna marinho no computador e em painel lateral no celular. As abas de topo da agenda saíram.
- **O nome do produto aparece no título, no topo e no rodapé** do painel, do acesso e da página inicial. Nas páginas do negócio continua só no título e no rodapé, como na T6. `ProductNameTest` confere cada tela e cada e-mail.
- **A página inicial tem uma régua do dia que se pode tocar,** com nomes inventados e sem gravar nada. O produto aparece na primeira dobra.
- **Sucesso vira "Alteração salva."** em todo formulário que grava por `InteractsWithTenant::persisted`. A agenda mantém os avisos com o texto de cada ação.
- **Botão de envio não usa `wire:loading.attr="disabled"`.** O Livewire já desliga o botão do `wire:submit`; com os dois, ele ficava preso depois de uma falha de rede, e o aviso mandava tocar de novo. Valia também para "Confirmar" da página pública, corrigido junto.
- **O aviso de falha também vive dentro do painel lateral,** no fluxo e só com o painel aberto. Fora dele ficaria atrás do `<dialog>`.
- **Lista vira item no celular e no tablet** (`.table-list`, abaixo de 1024 px), com o nome da coluna ao lado do valor. Em 768 px a tabela partia nome e preço no meio.
- **Na lista de profissionais aparecem três procedimentos e a contagem do resto.**
- **Os apelidos das cores antigas saíram do `app.css`,** junto com `x-input`, `x-modal-center` e `x-agenda.field`.
- **`qa/panel.mjs` cobre painel, acesso e início.** `node qa/screens.mjs panel` e `node qa/a11y.mjs panel` rodam os três.
- **Painéis fecham antes de a página ser guardada.** O Livewire guarda o HTML para o "voltar" depois de `livewire:navigating`; um `<dialog>` guardado aberto voltava fora do modo modal, cobrindo a tela e sem Esc. Um ouvinte único em `app.js` fecha todos, em vez de um atributo em cada painel. Na volta para frente, o painel lateral reabre modal porque o estado do componente ainda diz que está aberto.
- **`x-field` aceita `id`.** O painel de categorias repetia o `id="search"` da lista por baixo e ficava sem nome para o leitor de tela. O axe não pega isso, então `qa/a11y.mjs` também reprova id repetido e campo visível sem rótulo.

## 2026-12-24, T8

- **A página testa três navegadores, seis larguras, dois temas e movimento reduzido** (`node qa/site.mjs`). É o pedido do dono para toda página de `site/` e vale mais que o plano. Por isso a página ganhou tema escuro, que o produto continua sem ter.
- **Dois vídeos, um para tela larga e outro para celular,** escolhidos por CSS. Num vídeo só, os três aparelhos ficavam com 100 px de largura em 375 px.
- **O vídeo é montado de fotos das três telas** com o produto rodando, não de gravação contínua: o tempo de cada quadro é fixo, o texto fica nítido e o arquivo pequeno. A espera de 30 s da agenda é cortada com um recarregar, e a legenda diz isso.
- **No produto, quem perde o horário só sabe ao confirmar,** e não ao tocar. O vídeo mostra assim, diferente do roteiro da seção 10 da arquitetura.
- **A página tem um script de quatro linhas,** para o vídeo tocar sozinho só sem `prefers-reduced-motion`. Sem JavaScript ele fica na capa, com o botão de tocar. O HTML e o CSS continuam sem build.
- **Aviso de direitos em nome de "Contribuidores do projeto",** sem nome de pessoa. O dono troca se quiser.
- **Código de conduta escrito aqui,** curto, em vez de copiar um texto de terceiro. Relato de conduta e de falha vai pelo formulário privado do GitHub, sem e-mail no repositório.
- **`.env.example` troca `MAIL_ENCRYPTION` por `MAIL_SCHEME`,** que é o que o `config/mail.php` lê.
- **Actions do CI travadas por commit,** com a versão no comentário. O CI também roda os roteiros de tela do produto e `qa/site.mjs`.
- **Nomes de arquivo em português em `qa/` ficam.** Desfeito em 24/12/2026: ver "nomes em inglês", no fim.
- **`qa/site.mjs` dá aos navegadores uma pasta pessoal própria** (`CFFIXED_USER_HOME`). No macOS o Firefox do Playwright não abria sem poder criar o perfil, e assim nada é escrito na pasta da pessoa.
- **A agenda do vídeo ganhou dois nomes a mais** em `qa/scenario.php`: três reservas seguidas de "Ana Lima" pareciam defeito.
- **`qa/screens.mjs` sobe um produto novo a cada largura.** Na execução completa, quatro roteiros estouravam o prazo só na segunda e na terceira largura, porque partiam do que a anterior tinha remarcado e bloqueado. Como o CI roda o arquivo inteiro, falharia lá.
- **A sessão dos roteiros do painel vale só para o produto que a criou** (`qa/panel.mjs`). Com um produto por largura, o cookie guardado caía no login em 768 e 1440 px; quem só abria a tela passava fotografando o login. Agora isso reprova.
- **Os vídeos têm uma faixa vazia embaixo, na cor do fundo,** para os controles do navegador não cobrirem a agenda na capa.
- **As imagens que `qa/screens.mjs` regrava não entram nesta tarefa.** A tela do produto não mudou; a T9 regrava.
- **O apoio dos testes anota os workers assim que o servidor sobe** (`tests/Support/HttpServerTestCase.php`, fora da lista de arquivos da T8). A suíte falhou porque o PHP caiu com SIGSEGV; com o processo principal morto, os 8 workers ficavam vivos, segurando a porta e a fila do Mac. A queda em si é do PHP 8.4.20 e não foi corrigida nem escondida com nova tentativa.

## 2026-12-24, T9

- **Portas 4270 e 4271 no clone,** no lugar de 8000 e 5173, por regra de quem rodou o teste. Só `APP_URL` e a porta do Vite mudaram, e só no clone.
- **O cadastro não foi enviado no navegador.** O formulário exige CPF ou CNPJ, e o QA não digita documento. Os dois negócios da instalação só migrada foram criados por comando, sem documento.
- **Os roteiros da jornada não ficaram no repositório.** Os que se repetem já estão em `qa/` e na suíte. As telas da jornada estão em `docs/evidencias/qa/`.
- **Critério com parte não testada conta como "passou" com a parte escrita ao lado,** em vez de esconder a falta ou reprovar o que funcionou.
- **Os sete defeitos de tela voltam para o dev** em `docs/validacao.md`. Nada do produto mudou nesta tarefa.
- **A nova direção de arte da página e do painel não entrou aqui.** Precisa de tarefa de tela antes de publicar, e as imagens terão de ser regravadas.

## 2026-12-24, correções da validação final

- **Ligar o Google a uma conta sem e-mail confirmado troca a senha.** O cadastro não confirma o e-mail, então a senha podia ser de quem cadastrou o endereço de outra pessoa e continuava valendo. Senha e `remember_token` viram valores sorteados na mesma gravação do `google_id`. Quem se cadastrou de boa-fé também perde a senha e pede outra em "Esqueceu a senha?". Conta já confirmada mantém a dela.
- **A chave de entrada no subdomínio morre com a senha.** Emitida antes de uma troca, ela ainda abria a conta por até 60 segundos. Vale para o Google, para a redefinição e para a troca no perfil.
- **O histórico antigo não é publicado.** Resolvido em 25/12/2026: o projeto foi para um repositório novo, que começa do zero.

## 2026-12-24, nomes em inglês

- **Tudo que é nome no código passou para o inglês,** por pedido do dono: comandos, papéis, arquivos de rota e de `qa/`, pasta de licenças, testes, telas dos roteiros, exceções internas e texto de log. Comentário, documento e texto de tela seguem em português. A regra de negócio não mudou.
- **Comandos:** `admin:create` e `bookings:remind`. As perguntas e respostas deles no terminal são texto para pessoa e ficam em português.
- **Papéis gravados:** `central-admin` e `owner`, trocados na própria migration, porque o projeto nunca foi publicado. Banco local criado antes disto precisa de `php artisan migrate:fresh --seed`.
- **O token do link de gestão usa o prefixo `booking:`.** Links criados antes, em banco local, deixam de abrir.
- **Ficam em português os endereços:** `/cadastro`, `/c/agendar`, `?dia=`, `?ver=semana`, `?profissional=`, `?procedimento=`, `#instalar` e o subdomínio `oficina-demo`. A pessoa vê todos na barra do navegador, por isso `Calendar` compara com `dia` e `semana`.
- **Marcas do log:** `[ERROR]`, `[INFO]` e `[WARN]`. Em `reason` e `action` pode aparecer a frase que a pessoa leu na tela, em português: é cópia do aviso, não texto do log.
- **Os documentos do programa mantêm o nome** (`docs/decisoes.md`, `docs/validacao.md`, `docs/evidencias/` e os demais). O programa procura esses caminhos. As imagens dentro de `docs/evidencias/design/` passaram para o inglês.
- **As imagens só mudaram de nome.** Foram tiradas antes desta troca; a tarefa que refaz as telas grava outras.
- **`agenda` fica nos nomes de código:** é palavra inglesa e já nomeava o componente e a pasta.
- **Nenhuma coluna ou tabela tinha nome em português,** então não houve migration nova.

## 2026-12-24, página e painel na ficha de design

- **O nome é `multi-tenant`,** como na ficha. Trocado em 25/12/2026 por `hourpeg`: ver o fim. "Agendamento" sai de `APP_NAME`, dos dois README, do `composer.json` e da página. Segue como palavra comum nos textos.
- **O produto também tem tema escuro,** pelo sistema da pessoa, sem botão de troca. A ficha dá as duas paletas. No produto o padrão é o claro; na página, o escuro. Desfaz "Tema escuro fora da v1".
- **Os tokens passam a dizer a função** (`accent`, `booked`, `ink-soft`), não a cor (`navy-800`). Com dois temas, um nome de cor mentiria em um deles.
- **Telas do cliente, de acesso, de erro e a inicial usam a mesma coluna de 420 px,** com a régua na margem.
- **O painel perde a barra lateral e ganha quatro abas.** O que era menu virou a tela `/negocio`, um índice com procedimentos, profissionais, folgas, bloqueios, regras, página e perfil. O administrador vê Painel, Negócios, Usuários e Perfil.
- **A agenda é uma grade de 5 em 5 minutos, na escala da ficha:** 15 minutos são 16 px no computador e 20 px no celular. Nem o rótulo da hora nem o texto da reserva contam na altura. A exceção é a reserva mais baixa que o toque (48 px no celular, 24 px no computador): as linhas dela crescem até esse mínimo, iguais em todas as colunas, e por isso uma reserva longa ao lado de uma curta fica mais alta que outra de mesma duração. `qa/inspect.mjs` mede as linhas e os blocos em toda tela com agenda.
- **O bloco mostra nome e hora; serviço e telefone só entram quando cabem inteiros.** O resto está na folha. Nome longo termina em reticências. Numa linha só e estreita fica a hora de início, e a de término vai para o leitor de tela. Rejeitado crescer a linha para caber o texto: a altura deixaria de ser a duração.
- **Folga aparece junto do nome do profissional** e no primeiro vão livre de meia hora da coluna; "Fechado" também desce até esse vão. Sem vão, a palavra fica para o leitor de tela. O trecho tem contorno `ink-soft`, que passa de 3:1, e a hachura dentro dele é mais fraca: com o traço a 3:1, uma coluna inteira de folga pesava mais que as reservas.
- **No celular, com mais de dois profissionais, aparece um por vez,** com seletor.
- **A reserva abre em folha, sem sair da agenda.** O endereço próprio dela continua valendo, porque os e-mails apontam para ele.
- **"Carregando" e "Alteração salva." dividem um lugar reservado,** e o aviso de conexão entra no fluxo. Antes eram faixas fixas, que cobriam o topo e o Confirmar. A atualização automática da agenda que falha não avisa: a próxima tenta de novo em 30 segundos.
- **O botão Confirmar deixou de ficar preso ao rodapé.** Preso, cobria campo no celular baixo e disputava lugar com o aviso.
- **A etapa final recebe o foco sem rolar** e a tela volta ao topo. O navegador rolava até o título focado e escondia "Horário reservado".
- **O `select` tem seta desenhada em CSS.** O Safari ignora a altura do nativo, que ficava com 25 px.
- **A página faz a conta da reserva no navegador** (`site/booking.js`), com os mesmos três estados do produto: ocupado, não cabe e livre. Sem JavaScript, ela mostra a história inteira para 09:45.
- **Os passos da página são três seletores e a grade de horas,** já respondidos. Dá para reservar com um toque.
- **Um vídeo só,** o celular de quem perde o horário, com os controles do navegador e sem tocar sozinho. A agenda virou imagem, uma por tema e uma para tela estreita. Desfaz "Dois vídeos".
- **`qa/record.mjs` grava no WebKit,** o único dos três que escreve o campo de data em português sem mexer no sistema. O roteiro não rola a tela por conta própria.
- **`qa/a11y.mjs` foi dividido.** O axe entrou em `qa/screens.mjs`, que já abria cada tela; teclado e movimento ficaram em `qa/keyboard.mjs`. Uma abertura por tela em vez de duas.
- **Os roteiros aceitam grupo, navegador e largura em qualquer ordem** e recusam o que não conhecem. Tudo sai de `selection()`, em `qa/server.mjs`.
- **Prints só do Chromium em 375, 768 e 1440 px,** nos dois temas, em JPEG. Os outros navegadores e larguras são conferidos sem guardar imagem, para o repositório não crescer.

## 2026-12-25, validação das telas novas

- **As imagens da jornada antiga saíram de `docs/evidencias/qa/`.** Mostravam telas que não existem mais. Ficaram as da jornada nova.
- **Firefox e WebKit rodaram em 320 e 1440 px,** nas 120 telas. As outras larguras valem pela rodada das telas, para poupar a máquina.
- **O texto da página não mudou.** `site/` ganhou imagens e vídeo novos; os defeitos 12 e 11 estão nos limites do README, para onde a página já aponta.
- **Os defeitos 11 a 14 voltam para o dev.** Nada do produto mudou nesta tarefa.

## 2026-12-25, defeitos 11 a 14

- **O foco vai para o resultado de cada gravação da agenda:** o primeiro campo recusado ou o aviso. Assim ele fica à vista e é lido, sem faixa fixa por cima da tela. Vale para as sete telas que usam `feedback.blade.php`; quem salva pela folha vai ao aviso, e não de volta à linha da lista.
- **Em Expediente e Regras o aviso saiu do alto e fica acima do botão.** No alto, a pessoa seria levada para longe de onde estava, com até 28 campos para atravessar de novo pelo teclado.
- **Um erro novo apaga o aviso de sucesso anterior,** para "Expediente salvo." não ficar ao lado de um campo recusado.
- **Cancelar diz só "Reserva cancelada.",** em qualquer dia. "O horário está livre" também era falso com profissional desativado, hora passada ou expediente trocado, e conferir tudo isso para uma frase não vale o código.
- **A folha é nomeada pelo título que ela mostra** (`aria-labelledby`), não por um texto à parte.
- **A imagem da agenda da página tem 756 px de altura,** até o fim da hora das 15h.

## 2026-12-25, o nome hourpeg

- **O produto se chama `hourpeg`,** de "peg an hour", marcar uma hora. `multi-tenant` é termo técnico: diz como o sistema guarda os negócios, não o que faz por quem usa, e some no meio de outros repositórios com a mesma palavra. O dono autorizou o repositório novo e deixou a escolha do nome com o time.
- **O nome vale para** `APP_NAME`, `composer.json`, `package-lock.json`, banco de exemplo, README, documentos, página e endereços. `multi-tenant` continua onde é termo técnico: palavra-chave do Composer, comentário e pacote de biblioteca. Também continua no registro do que já aconteceu, em decisões antigas e no nome de um arquivo apagado.
- **Repositório novo, com histórico novo:** `edsuuu/hourpeg`. O código parte do mesmo estado do anterior; os commits citados em `docs/validacao.md` são de lá.
- **Tabela, coluna, migration, rota e regra de negócio não mudaram.** Quem já tem instalação só troca `APP_NAME`, se quiser o nome novo. O banco segue com o nome que tiver.
- **O símbolo ganhou o pino.** Era um bloco solto sobre a régua do dia; o traço do meio agora sobe até ele e o prende. Cores e formas são as mesmas.
- **Portas 4720 a 4729 nos testes e em `qa/`,** no lugar de 4270 a 4279, para este projeto e o anterior rodarem na mesma máquina.
- **As telas de `docs/evidencias/design/` e de `site/assets/` foram regravadas** com o nome novo. Doze imagens de `docs/evidencias/qa/`, de uma jornada feita à mão antes da troca, saíram por mostrar nomes antigos; o relato delas continua em `docs/validacao.md`.

## 2026-12-25, a primeira execução do CI

- **MySQL não mostrou defeito do produto.** Passaram 232 de 233 testes, inclusive os 80 pedidos simultâneos. O que falhou comparava uma lista sem pedir ordem: o SQLite devolve na ordem de criação, e o MySQL, pela chave, que é sorteada. O teste passou a pedir a ordem. Nenhuma tabela, coluna, migration ou regra mudou.
- **"Alteração salva." vale por 4 segundos, onde a pessoa estiver.** A folha do catálogo só fecha com a resposta de um segundo pedido. Com rede de verdade o aviso era escrito nela e sumia junto, em 0,1 a 0,2 s. Agora ele passa para o topo da página quando a folha fecha e volta depois de um "Carregando". Uma falha o apaga.
- **O calendário mede a própria coluna, não a janela.** A barra de rolagem clássica (Linux e Windows) tira 15 px, que a consulta por largura da janela não vê, e o dia ficava com 42 px. Até 287 px de coluna, ele vai de borda a borda e sem vão entre os dias.
- **No horário estreito da agenda o telefone diminui até caber,** de 14 para 12,7 px no pior caso (janela de 320 px com barra). Ele continua sem quebrar linha.
- **O roteiro do expediente espera o Livewire ligar o formulário.** Na segunda execução, o Chromium em 1024 px não achou o aviso de salvo. O roteiro clicava logo depois de trocar de tela, e o que é enviado antes de o formulário ligar se perde.
- **Um envio novo apaga o "Alteração salva." anterior.** Sem isso, um campo recusado em menos de 4 segundos aparecia junto com o aviso de sucesso.

## 2026-12-25, página pública refeita

- **O painel no lugar da coluna de celular.** A página anterior era uma coluna de 500 px no computador e não dizia o que era o produto. A nova é uma cena em Three.js: um furo a cada 5 minutos, uma reserva é um pino com um dente por furo, e o pino do segundo cliente bate e fica em cima. É a regra do banco em objeto.
- **Só o Three.js 0.180.0, sem GSAP nem Lenis.** A câmera é uma interpolação entre paradas ligada à rolagem nativa. A 0.180.0 ainda traz o arquivo `.min.js` pronto no npm e a sombra é um trecho de GLSL trocável; as mais novas não servem sem build.
- **Desenha só quando algo se mexe.** Parada, a cena não gasta placa de vídeo. Em máquina lenta perde definição enquanto anda e o último quadro sai inteiro.
- **Sem WebGL ou sem JavaScript, fotos da própria cena.** A reserva funciona sem WebGL, com uma foto para cada passo. As fotos (`scene-*.webp`) foram tiradas com o texto da página escondido; quem mudar a cena precisa tirar outras.
- **Special Gothic Expanded One nos títulos e Special Gothic no texto,** as duas OFL e em WOFF2, com a licença em `site/assets/special-gothic.txt`. O vinho laqueado, o rosa dos pinos, o laranja de quem visita e o azul do segundo cliente substituem a ficha antiga desta página no `DESIGN.md`, revogada pelo dono.

### Acabamento da página

- **A demonstração fica presa por mais de uma tela.** Quem rola de 0,75 em 0,75 de janela passa por ela inteira. O formulário em uso nunca fica transparente.
- **A recusa é o ponto alto:** o painel passa de vinho para azul, a palavra ocupa a largura e o aviso é o do produto. Depois Bruno escolhe outro horário, e o pino dele fica ao lado do seu.
- **As telas do cliente passam na horizontal,** cinco, do serviço à reserva. A agenda começa colada na reserva de Marina e abre até a largura toda. As telas saem de `qa/record.mjs`, com o produto rodando.
- **O texto some enquanto a câmera viaja.** O nome sai de cena nas seções do meio, e os pinos da gravação sobem na velocidade da rolagem. Sem isso, texto rosa cruzava peça rosa.
- **O vídeo tem um botão só,** no lugar da barra do navegador, que cobria a recusa. Sem JavaScript a barra volta. Ele não toca sozinho.
- **Em tela de toque a cena usa menos amostras** de sombra e de desfoque e até 1,25 ponto por pixel; no resto, até 1,5.
- **A faixa lisa de 112 px das fotos de rolagem era da captura.** Fotografada durante a rolagem, a parada tem 111 linhas lisas no alto; a mesma parada, depois de a cena parar, tem zero. O topo da tela de desenho ficou em 0 em todas.
- **A Special Gothic Expanded teve a altura de linha reduzida no arquivo** (de 1,30 para 1,00). O desenho das letras não mudou. A caixa invisível de cada linha passava por cima da vizinha.
- **`qa/site.mjs` foi reescrito para a página nova.** Entram a reserva até o desfecho, sem WebGL, o contraste contra o que a cena desenha, em movimento e em cada passo, e a conta de desenhos com a cena parada. A página tem um tema só: cada largura roda uma vez no escuro com movimento e uma no claro com movimento reduzido, e as fotos `site-*-dark.jpg` saíram.
- **No CI ele roda com `xvfb-run`.** Sem uma tela, mesmo virtual, o Firefox não abre WebGL e só a versão sem cena seria conferida.

### Defeitos menores da revisão da página

- **No desfecho as letras do nome sobem também na vista larga,** como já subiam em pé, e só voltam depois que o quadro fecha. Com você às 09:45 e Bruno às 17:00 elas caíam atrás do título.
- **Sem WebGL, a foto do passo só aparece para a reserva que ela mostra** (corte com Lia, 09:45, e Bruno às 11:15). Com outra escolha fica só o fundo. Tirar foto de cada combinação não compensa: são mais de cem.
- **`qa/site.mjs` tem job próprio no CI,** só com Node e só quando `site/`, `qa/` ou o workflow mudam, conferido com `git diff`. O Chromium roda em quatro partes, e largura nova em `qa/server.mjs` precisa entrar numa delas. Mudar um título do README não dispara o teste, embora ele confira os links da página para lá.
- **O contraste contra a cena passou a ser medido nas seis larguras,** e não em quatro, inclusive no par 09:45 e 17:00. Achou dois cruzamentos de texto e pino que ninguém tinha medido: o parágrafo dos cinco minutos em 1920 por 900 px e o título da agenda em 1024 px. Nessas duas paradas o quadro ganhou altura mínima, e em janela mais larga que 16:9 o título dos cinco minutos segue a altura dela. Em 1440 por 900 px nada mudou. `scene-minutes.webp` não foi refeita: mostra os mesmos pinos, um pouco mais perto.
- **As fotos do Chromium saem do CI como artefato do job,** guardado por sete dias, com `actions/upload-artifact`, a única action nova. Também entraram fotos em 1920 px, da agenda, da fila de celulares, da instalação e da página sem WebGL.
