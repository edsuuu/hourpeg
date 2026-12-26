# hourpeg

Página de horário marcado para salão, estúdio, clínica e oficina. A pessoa abre o link no celular, escolhe o serviço, com quem, o dia e um horário livre, e confirma, sem criar conta. O negócio vê a agenda e nunca recebe dois clientes no mesmo horário. Vários negócios usam a mesma instalação, cada um no seu subdomínio, sem ver os dados do outro.

Laravel 13, Livewire 4, SQLite por padrão e MySQL por variável de ambiente. Licença MIT. [Página com uma reserva de exemplo](https://edsuuu.github.io/hourpeg/) · [English](README.en.md)

![Agenda do dia no painel: uma coluna por profissional, com as reservas em blocos e as horas fechadas hachuradas](site/assets/agenda-light.png)

## Instalar na sua máquina

Precisa de:

- PHP 8.4 com as extensões comuns do Laravel e `pdo_sqlite`
- Composer 2
- Node 22.12 ou mais novo, com npm
- Git

```bash
git clone https://github.com/edsuuu/hourpeg.git
cd hourpeg
composer setup
composer dev
```

`composer setup` instala as dependências, cria o `.env`, o banco SQLite e os arquivos da tela e cadastra dois negócios inventados. **Guarde o que ele escreve no terminal:** o e-mail e a senha do dono de cada negócio aparecem uma vez só.

`composer dev` deixa no ar o servidor, a fila de e-mails e o Vite:

| Endereço | O que é |
|---|---|
| `http://localhost:8000` | página inicial, cadastro e entrada |
| `http://studio-demo.localhost:8000` | página pública do negócio de demonstração |
| `http://oficina-demo.localhost:8000` | o segundo negócio, em outro fuso |

Os e-mails não saem da máquina: ficam escritos em `storage/logs/laravel.log`.

Chrome, Firefox e Edge abrem `*.localhost` sem configurar nada. Se o seu navegador não abrir o subdomínio, acrescente `127.0.0.1 studio-demo.localhost` ao arquivo de hosts.

## Usar

### Cliente

Abre o link do negócio, toca em **Agendar horário** e escolhe serviço, profissional, dia e horário. Informa nome, telefone e e-mail. A tela de confirmação e o e-mail trazem o link para ver, remarcar ou cancelar até o prazo do negócio.

### Dono do negócio

1. Crie a conta em `/cadastro`, com o subdomínio e o fuso do negócio.
2. Em **Procedimentos**, cadastre o que você oferece, com preço e duração.
3. Em **Profissionais**, cadastre quem atende, marque o que cada um faz e abra o **Expediente** de cada um. Sem expediente, não há horário livre.
4. Em **Regras**, ajuste a grade de horários, a antecedência, a janela de dias e o prazo de cancelamento.
5. Use **Folgas** (dias inteiros) e **Bloqueios** (um trecho do dia) para fechar horários.
6. Em **Ver a página pública**, o botão **Editar página** muda logo, texto, endereço e redes. Divulgue o endereço dessa página.

**Agenda** mostra o dia ou a semana, atualizada a cada 30 segundos. Abrindo uma reserva você remarca ou cancela. **Clientes** tem a busca e o histórico. **Produtos** é um catálogo à parte, que não entra na reserva.

### Administrador da instalação

```bash
php artisan admin:create
```

Pergunta nome, e-mail e senha. Entrando no domínio principal, o administrador vê os negócios, os usuários e o log em `/log-viewer`.

## Hospedar

A instalação precisa de um servidor web apontando para a pasta `public/`, de um domínio com curinga no DNS (`agenda.example.com` e `*.agenda.example.com`, com certificado para os dois), de um processo para a fila e do agendador.

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
cp .env.example .env
php artisan key:generate
# agora edite o .env, como na tabela abaixo
php artisan migrate --force
php artisan storage:link
php artisan admin:create
php artisan optimize
```

Rode `php artisan optimize` de novo sempre que mudar o `.env`.

| Variável | O que pôr |
|---|---|
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_URL` | o endereço principal, **com esquema e porta**: `https://agenda.example.com`. Dele saem os subdomínios, os links dos e-mails e o retorno do Google. Porta diferente de 80 e 443 precisa estar escrita |
| `APP_NAME` | o nome que aparece nas telas e nos e-mails |
| `APP_KEY` | gerada pelo `key:generate`. Veja o aviso abaixo |
| `SESSION_SECURE_COOKIE` | `true` em HTTPS |
| `TRUSTED_PROXIES` | só atrás de proxy reverso ou balanceador |
| `BOOKING_RATE_LIMIT` | confirmações e remarcações por minuto, por negócio e IP. Padrão: `10` |

**`APP_KEY`: guarde uma cópia e não troque.** O link que o cliente recebe para remarcar ou cancelar é calculado a partir dela. Trocar a chave invalida todos os links já enviados, e `APP_PREVIOUS_KEYS` não os recupera.

**`TRUSTED_PROXIES`** fica vazio quando o servidor atende o cliente direto. Atrás de proxy, sem essa variável todos os clientes parecem ter o mesmo IP e dividem o mesmo limite de tentativas. Ponha os IPs ou faixas do proxy separados por vírgula (`10.0.0.5,10.0.1.0/24`). `*` confia em qualquer origem, e só serve quando o servidor é inalcançável a não ser pelo proxy.

**`BOOKING_RATE_LIMIT`** limita o abuso do formulário público, que manda e-mail para o endereço digitado. Aumente se muita gente reserva pela mesma rede, como numa recepção.

### Fila e agendador

Os e-mails saem pela fila, e o lembrete de 24 horas sai pelo agendador. Sem os dois processos, nada é enviado.

```bash
php artisan queue:work --tries=3
```

Deixe esse comando sob um supervisor (systemd, Supervisor ou o do seu painel) e rode `php artisan queue:restart` depois de cada atualização. Para o agendador, uma linha no cron:

```text
* * * * * cd /caminho/do/projeto && php artisan schedule:run >> /dev/null 2>&1
```

### MySQL

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=hourpeg
DB_USERNAME=hourpeg
DB_PASSWORD=
```

Precisa da extensão `pdo_mysql` e de MySQL 8.4. Sem `DB_CONNECTION`, vale SQLite, que atende uma instalação pequena: grava um pedido por vez.

### SMTP

```env
MAIL_MAILER=smtp
MAIL_HOST=
MAIL_PORT=587
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM_ADDRESS=
```

Para a porta 465, acrescente `MAIL_SCHEME=smtps`.

### S3

Só os logos são enviados pelas pessoas. Por padrão ficam no disco do servidor; para S3 ou compatível:

```env
LOGOS_DISK=s3
AWS_ACCESS_KEY_ID=
AWS_SECRET_ACCESS_KEY=
AWS_DEFAULT_REGION=
AWS_BUCKET=
# para serviço compatível que não é da AWS:
AWS_ENDPOINT=
AWS_USE_PATH_STYLE_ENDPOINT=true
```

O navegador busca o logo direto do bucket, então os objetos de `logos/` precisam de leitura pública.

### Login com Google

Opcional. Sem chave, o botão não aparece.

```env
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
```

No Google Cloud, o endereço de redirecionamento autorizado é o `APP_URL` seguido de `/oauth2/google/callback`. Só entra quem já tem conta com o mesmo e-mail, verificado pelo Google.

O cadastro não confirma o e-mail. Por isso, na primeira entrada com o Google, a senha de uma conta ainda não confirmada deixa de valer e as outras sessões caem. Quem quiser voltar a usar senha pede outra em "Esqueceu a senha?".

### Atualizar

```bash
git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize
php artisan queue:restart
```

Faça cópia do banco antes.

## Limites conhecidos

O que ainda não foi testado:

- **Instalação real em MySQL:** a suíte passa inteira no CI, em MySQL 8.4 (233 testes), inclusive os 80 pedidos simultâneos, mas nenhum servidor em uso foi testado.
- **SMTP, S3 e login com Google** de verdade: nunca ligados a um serviço real. O Google é testado com o retorno simulado.
- **Servidor web de produção** (nginx, Apache, FrankenPHP) e proxy reverso real: não testados.
- **Navegadores:** as telas foram conferidas em Chromium, Firefox e WebKit sem janela, e a jornada completa de cliente e dono, só em Chromium. Safari de verdade, celular físico e leitor de tela ficaram de fora.
- No painel, o envio do logo e o cancelamento com a pergunta do navegador foram conferidos no Chromium; o logo não tem teste automático no navegador. O preenchimento por CEP também não tem.
- **Windows:** não testado.
- No macOS com PHP 8.4.20, o servidor embutido do PHP (o do `composer dev` e dos testes) caiu com falha de segmentação em 2 rodadas dos testes de 80 pedidos simultâneos. A falha é dentro do PHP e a causa não foi achada; a rodada seguinte costuma passar. Em produção use um servidor web de verdade.

Como funciona hoje:

- A agenda se atualiza a cada 30 segundos, não em tempo real.
- O lembrete é enviado 24 horas antes. Reserva feita com menos antecedência recebe o lembrete no ciclo seguinte.
- Excluir um cliente apaga os dados dele das reservas antigas, mas não os de um e-mail que já está na fila ou em `failed_jobs`.
- Com mais de um servidor, o cache precisa ser compartilhado.
- Não há pagamento, WhatsApp, SMS, login de profissional, conta de cliente, `.ics` nem domínio próprio por negócio. Também não se apaga profissional ou negócio.

## Desenvolvimento

```bash
composer test          # suíte; usa .env.testing e as portas 4720 a 4729; precisa de public/build
vendor/bin/pint        # formatação
```

Os roteiros de tela sobem o produto com um banco próprio e abrem três navegadores sem janela:

```bash
npx playwright-core install chromium firefox webkit   # uma vez
npm run build
node qa/contrast.mjs    # contraste dos pares de cor, nos dois temas
node qa/screens.mjs     # todas as telas: axe, rolagem lateral, texto cortado, alvo de toque
node qa/keyboard.mjs    # teclado, foco, voltar do navegador e movimento reduzido
```

Sem parâmetro, rodam os três navegadores em 320, 375, 768, 1024, 1440 e 1920 px. Para rodar só uma parte, em qualquer ordem: `node qa/screens.mjs panel firefox 375`, ou `SCREEN=agenda node qa/screens.mjs webkit 768`. Os prints de 375, 768 e 1440 px no Chromium, claro e escuro, vão para `docs/evidencias/design`.

A página do projeto (`site/`) é HTML, CSS e módulos JavaScript, com o Three.js guardado em `site/assets`. Não tem build nem pedido a outro domínio:

```bash
node qa/site.mjs      # confere a página, a reserva de exemplo e a cena 3D; aceita navegador e largura
node qa/record.mjs    # regrava telas e vídeo com o produto rodando; precisa de ffmpeg
```

Veja [CONTRIBUTING.md](CONTRIBUTING.md) e as [primeiras tarefas](docs/primeiras-tarefas.md). Falha de segurança vai por [SECURITY.md](SECURITY.md), não por issue pública.

## Licença

[MIT](LICENSE). Fontes e pacotes de terceiros em [NOTICE](NOTICE).
