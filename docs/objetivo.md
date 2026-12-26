# Objetivo

Um negócio que atende com hora marcada (salão, estúdio, clínica, oficina) publica um link. A pessoa abre o link no celular, escolhe o que quer, com quem, o dia e um horário livre, e confirma. O negócio vê a agenda e nunca recebe dois clientes no mesmo horário. Vários negócios usam o mesmo sistema, cada um no seu subdomínio, e nenhum enxerga dado do outro.

O nome público é `hourpeg`, o mesmo do repositório: vem de "peg an hour", marcar uma hora. Quem hospeda troca em `APP_NAME`.

## Para quem

| Quem | O que consegue quando a v1 estiver pronta |
|---|---|
| Cliente, no celular, sem conta | Agendar em menos de um minuto, receber a confirmação por e-mail, remarcar e cancelar pelo link do e-mail até o prazo do negócio |
| Dono do negócio | Cadastrar o negócio, os procedimentos, os profissionais, o expediente, as folgas e os bloqueios; ver a agenda do dia e da semana; cancelar e remarcar; consultar os clientes; receber aviso de cada reserva |
| Quem hospeda | Instalar com um comando, sem MySQL, S3, SMTP nem chave do Google, ligar cada um desses por variável de ambiente quando precisar e criar o primeiro administrador com um comando |
| Administrador da instalação | Ver os negócios e os usuários cadastrados |

## Ponto de partida

O projeto já existe e continua: Laravel, Livewire, `stancl/tenancy` por subdomínio, `spatie/laravel-permission`, auditoria, login com Google, cadastro de negócio, usuários, categorias, procedimentos e produtos. O que falta é o principal, a reserva: `resources/views/livewire/clients/schedule.blade.php` só tem um título. Parte do que existe não roda (lista em `docs/arquitetura.md`, seção 8) e é corrigida, não reescrita.

## Critérios de aceite

Cada um é conferido por teste automático ou pelo roteiro de QA, com o comando ou a evidência em `docs/validacao.md`.

### Instalar

1. Em um clone limpo, `composer setup` seguido de `composer dev` abre a página inicial em `http://localhost:8000` e o negócio de demonstração em `http://studio-demo.localhost:8000`, sem MySQL, S3, SMTP nem chave do Google instalados. Subdomínio que não existe (`http://nao-existe.localhost:8000`) volta para `http://localhost:8000`, com a porta.
2. `composer test` passa em um clone limpo, sem `.env` configurado à mão. Numa instalação hospedada, com o banco só migrado (`php artisan migrate --force`, sem seeder), os papéis já existem, o cadastro de negócio funciona e `php artisan admin:create` cria o primeiro administrador.

### Cliente, no celular (375 px)

3. O cliente conclui a reserva na ordem: procedimento, profissional, dia, horário, nome, telefone e e-mail, confirmar. Com um profissional só, a etapa de profissional não aparece. "Sem preferência" oferece os horários de todos os profissionais que fazem o procedimento.
4. Só aparece horário livre: dentro do expediente do profissional, fora de folga, bloqueio e outra reserva, com a duração inteira cabendo, depois da antecedência mínima e antes do fim da janela de dias.
5. A confirmação e os e-mails mostram data e hora no fuso do negócio, com o nome do fuso. Todo e-mail para o cliente (confirmação, remarcação e lembrete), também quando nasce de ação do dono ou do agendador, traz o link para gerir a reserva.
6. Pelo link, o cliente remarca para outro horário livre e cancela, até o prazo configurado. O horário antigo volta a aparecer como livre. Depois do prazo os botões somem e o servidor recusa o pedido. A remarcação mantém procedimento, profissional e duração, e funciona mesmo com o procedimento desativado depois da reserva. Se o profissional foi desativado, a página avisa que não há horário para remarcar e deixa cancelar.
7. Link com token inexistente ou alterado responde 404. Link de um negócio aberto no subdomínio de outro responde 404.
8. Nenhuma tela pública tem rolagem horizontal em 375 px, todo alvo de toque tem 44 px ou mais, o zoom do navegador funciona e o fluxo inteiro se completa só com o teclado.

### Sem dois no mesmo horário

9. Com 80 pedidos HTTP simultâneos de verdade para horários sobrepostos do mesmo profissional, o banco termina sem nenhuma sobreposição, nenhum pedido responde erro 500, nenhum para no limite de tentativas e quem perde lê "esse horário acabou de ser reservado". Provado no SQLite local e no MySQL do CI.
10. Remarcações, bloqueios e reservas novas disputando o mesmo horário ao mesmo tempo terminam sem sobreposição. A reserva que perde a remarcação continua no horário antigo, com todos os seus intervalos.
11. O servidor recusa horário forjado: fora da grade, com início fora de múltiplo de 5 minutos, no passado, fora do expediente, em folga, de profissional que não faz o procedimento, de procedimento ou profissional inativo.
12. Dois profissionais do mesmo negócio aceitam reservas no mesmo horário. Dois negócios aceitam reservas no mesmo horário.

### Negócio

13. O cadastro cria usuário, negócio e subdomínio numa transação e funciona sem internet. Subdomínio reservado (`www`, `admin`, `api`, `app`, `mail`) ou repetido é recusado. O formulário pede o fuso, já preenchido com `America/Sao_Paulo`, e grava as regras iniciais: o negócio recém-cadastrado calcula horários, lembrete e e-mails nesse fuso sem abrir a tela de regras.
14. Login por e-mail e senha aceita 5 tentativas por minuto por e-mail e IP. A reserva pública aceita 10 confirmações por minuto por IP em cada negócio, valor configurável; acima disso a tela pede para esperar, nada é gravado e nenhum e-mail sai. Atrás de proxy declarado em `TRUSTED_PROXIES`, o IP contado é o do cliente. "Esqueci a senha" não revela se o e-mail existe e o link só vale uma vez.
15. Sem `GOOGLE_CLIENT_ID`, o botão do Google não aparece e as rotas dele respondem 404. Com a chave, entra só quem já tem conta e e-mail verificado pelo Google, e o parâmetro `state` é conferido. O endereço de retorno do Google sai da rota e de `APP_URL`, sem variável própria.
16. Procedimentos e categorias: criar, editar, desativar e apagar. Procedimento com reserva não é apagado: a tela explica e oferece desativar. Duração de 5 a 480 minutos, múltipla de 5. Nome único dentro do negócio, e dois negócios podem repetir o nome.
17. Profissionais: criar, editar e desativar; escolher os procedimentos que cada um faz; expediente por dia da semana com até dois períodos, com início e fim em múltiplos de 5 minutos. Desativar um profissional lista as reservas futuras dele, que continuam valendo até o dono cancelar.
18. Folga de dias inteiros, de um profissional ou do negócio todo, tira os horários do período. A tela lista as reservas que já existem nele, para o dono remarcar ou cancelar.
19. Bloqueio de um trecho do dia ocupa o horário do profissional e é recusado quando cai sobre uma reserva.
20. A agenda mostra o dia e a semana, por profissional, no fuso do negócio, com reservas e bloqueios. O dono cancela e remarca por ela. Reserva cancelada não ocupa.
21. Clientes: lista com busca, histórico de reservas de cada um, edição de nome e telefone pelo dono e exclusão de quem não tem reserva futura. Cada reserva guarda o nome, o telefone e o e-mail digitados nela: outra reserva com o mesmo e-mail e outro nome não muda o cadastro nem as reservas anteriores. Excluir o cliente apaga também esses dados das reservas antigas dele.
22. Regras do negócio: fuso, grade de 15, 30 ou 60 minutos, antecedência mínima, janela de dias e prazo de cancelamento. Mudar o fuso não move reserva já feita.
23. Produtos e categorias de produto: criar, editar, apagar e buscar.

### Avisos por e-mail

24. Saem: confirmação, remarcação e cancelamento para o cliente; reserva nova, remarcada e cancelada para o negócio; lembrete para o cliente 24 horas antes, uma vez só, mesmo com dois processos de lembrete rodando juntos.
25. O e-mail sai pela fila, processado por `queue:work` de verdade, com os dados do negócio certo. Falha no envio não desfaz a reserva.

### Um negócio não enxerga o outro

26. Em toda rota do painel, usuário do negócio A no subdomínio do negócio B recebe 403, e nenhuma página de A mostra dado de B.
27. Em todo componente Livewire, id de outro negócio (em parâmetro, propriedade ou snapshot trocado) responde 403 ou 404 e nada muda no banco. Um teste de completude reprova quando um componente novo não tem teste de isolamento.
28. Um pedido Livewire feito por HTTP no subdomínio de A enxerga só os dados de A.
29. Sem negócio identificado no pedido, os models do negócio não devolvem linha nenhuma e recusam gravar.
30. O token de entrada entre domínios vale uma vez, por um minuto, e só no subdomínio do negócio do usuário.
31. O painel lateral só abre componentes de uma lista fixa. Visitante sem login não abre formulário do painel.
32. Arquivo enviado por um negócio (logo) não é lido por caminho adivinhado de outro, e o sistema funciona com disco local.

### Fuso

33. Negócio em `America/Manaus` com cliente em aparelho de outro fuso: o horário exibido, o gravado e o do e-mail são o do negócio. Em fuso com horário de verão (`Europe/Lisbon`), o dia da mudança não oferece horário que não existe nem repete horário.

### Qualidade e publicação

34. Nenhuma página pede arquivo a outro domínio: fontes, ícones, estilos e scripts saem do próprio app. A consulta de CEP é a única chamada externa, e a falha dela não impede salvar.
35. Telas públicas, de acesso e do painel passam no axe sem violação séria ou crítica, respeitam `prefers-reduced-motion` e têm contraste AA.
36. Cada tela foi aberta em 375, 768 e 1440 px, com os estados vazio, carregando, erro, sucesso, texto longo e muitos dados, e as imagens estão em `docs/evidencias/design/`.
37. Nenhum arquivo do repositório veio de pacote com licença incompatível com MIT: `lang/pt_BR` é escrito no projeto, e um teste lê o `composer.lock` e reprova pacote, de produção ou de desenvolvimento, em que todas as licenças sejam GPL ou AGPL. Pacote com licença alternativa permissiva, como a BSD-3-Clause do `nette/utils`, é aceito.
38. O nome do produto vem só de `config/app.php` e `APP_NAME`: um teste define `APP_NAME` com um valor único, abre as telas e os e-mails e encontra esse valor no título, no cabeçalho e no rodapé. A palavra "agendamento" como substantivo comum pode aparecer nos textos.
39. Uma pessoa que nunca viu o projeto segue o `README.md` e completa uma reserva. Existe `README.en.md` curto.
40. Nenhum arquivo, print, vídeo ou mensagem de commit traz caminho da máquina, usuário do sistema, nome ou e-mail de pessoa real, nem dado de negócio real.
41. O repositório tem licença MIT, guia de contribuição, código de conduta, política de segurança, modelos de issue e de PR, CI e `docs/primeiras-tarefas.md`; `site/` é HTML e CSS sem build, com prints e vídeo gravados do produto rodando.

## Fora da v1

- Pagamento, sinal e planos pagos. A aba de planos sai da tela.
- WhatsApp e SMS. Dependem de serviço pago de terceiro.
- Login de profissional com agenda própria. Na v1 o profissional é um cadastro do negócio.
- Reserva feita pelo dono dentro do painel. Ele usa o próprio link público.
- Trocar de profissional ao remarcar, apagar profissional e apagar negócio.
- Conta de cliente, com histórico e reservas recorrentes.
- Fila de espera, pacote de sessões, mais de um procedimento na mesma reserva e intervalo de preparo entre atendimentos.
- Sincronização com Google Agenda e arquivo `.ics`.
- Domínio próprio do negócio. Só subdomínio.
- Relatórios, despesas e orçamentos (os links sem destino saem do menu).
- Produtos dentro da reserva. A tela de produtos só é corrigida.
- Atualização da agenda em tempo real por WebSocket. A agenda atualiza a cada 30 segundos.

## Depende de terceiros ou do dono

- Login com Google de verdade precisa de credencial criada pelo dono no Google Cloud. Sem ela, vale o teste com o Socialite simulado.
- MySQL não está instalado nesta máquina. A prova de concorrência em MySQL roda no CI e passou em 25/12/2026 (execução 51821783101).
- Envio real de e-mail precisa de SMTP do dono. Local, o e-mail vai para o log.
- O dono autorizou publicar em `https://github.com/edsuuu/hourpeg`, com a página em `https://edsuuu.github.io/hourpeg/`. O repositório começa num commit novo, sem o histórico anterior. Está feito: o Pages está ligado em "GitHub Actions" e o endereço da página responde ([51896677260](https://github.com/edsuuu/hourpeg/actions/runs/51896677260)).
