const PASSWORD = 'password';
// Por `url`, que é um por produto no ar: num banco novo o cookie do anterior não vale.
const sessions = new WeakMap();

/** Entra pelo domínio central, como a pessoa faz. A sessão de cada negócio é reaproveitada. */
export async function signIn(page, url, slug) {
    const known = sessions.get(url) ?? new Map();
    sessions.set(url, known);
    if (known.has(slug)) {
        await page.context().addCookies(known.get(slug));

        return;
    }
    await page.goto(url('', '/login'));
    await page.getByLabel('E-mail').fill(slug ? `owner@${slug}.example` : 'admin@example.com');
    await page.getByLabel('Senha').fill(PASSWORD);
    await page.getByRole('button', { name: 'Entrar', exact: true }).click();
    await page.waitForURL('**/dashboard');
    known.set(slug, await page.context().cookies());
}

const heading = (page, name) => page.getByRole('heading', { name, exact: true }).waitFor();
const button = (page, name) => page.getByRole('button', { name, exact: true }).first();
const notice = (page, text) => page.getByText(text).first().waitFor();
const hang = (page) => page.route(/livewire.*update/, () => {});
const slow = (page) => page.route(/livewire.*update/, (route) => setTimeout(() => route.continue().catch(() => {}), 400));
const offline = (page) => page.route(/livewire.*update/, (route) => route.abort());

/** O resultado de salvar: o aviso ou o primeiro campo recusado tem o foco e está inteiro à vista, com o erro dele. */
async function answer(page, name) {
    await page.waitForFunction((expected) => (document.activeElement.id || document.activeElement.textContent).trim().startsWith(expected), name, { timeout: 5_000 }).catch(() => {
        throw new Error(`the focus did not go to "${name}"`);
    });
    const isInSight = await page.evaluate(() => [document.activeElement, document.getElementById(document.activeElement.getAttribute('aria-describedby'))]
        .filter(Boolean)
        .every((element) => {
            const { left, top, bottom } = element.getBoundingClientRect();

            return [top + 1, bottom - 1].every((y) => element.contains(document.elementFromPoint(left + 20, y)));
        }));
    if (!isInSight) throw new Error(`"${name}" is out of sight`);
}

/** O título chega antes de o Livewire ligar o formulário; o que for escrito ou enviado nesse meio se perde. */
async function openWorkHours(page) {
    await page.getByRole('link', { name: 'Expediente' }).first().click();
    await page.waitForFunction(() => document.getElementById('periods.0.0.ends')?._x_model);
}

/** Abre uma tela do painel já com a pessoa dentro. `then` faz o resto do caminho. */
function panel(name, path, then, { slug = 'studio', ...flags } = {}) {
    return {
        name,
        ...flags,
        open: async (page, tools) => {
            await signIn(page, tools.url, slug);
            await page.goto(tools.url(slug, typeof path === 'function' ? path(tools.scenario) : path));
            // Sem isto, um roteiro que só abre a tela passaria fotografando o login.
            if (new URL(page.url()).pathname === '/login') throw new Error('The session was refused: the screen fell back to the login.');
            await then?.(page, tools);
        },
    };
}

function access(name, path, then) {
    return {
        name,
        prefix: 'access',
        open: async (page, { url }) => {
            await page.goto(url('', path));
            await then?.(page);
        },
    };
}

/** Clica e espera o título do painel lateral. */
async function drawer(page, trigger, title) {
    await button(page, trigger).click();
    await page.getByRole('dialog', { name: title, exact: true }).getByRole('heading', { name: title }).waitFor();
}

const inDrawer = (page, label) => page.getByRole('dialog').getByLabel(label, { exact: true });
const submit = (page, name) => page.getByRole('dialog').getByRole('button', { name, exact: true }).click();

function shifted(date, days) {
    const moved = new Date(`${date}T12:00:00Z`);
    moved.setUTCDate(moved.getUTCDate() + days);

    return moved.toISOString().slice(0, 10);
}

const home = [
    { name: 'page', prefix: 'home', open: (page, { url }) => page.goto(url('')) },
    {
        name: 'example-booked',
        prefix: 'home',
        open: async (page, { url }) => {
            await page.goto(url(''));
            await button(page, '14:30').click();
            await button(page, 'Outra pessoa tenta o mesmo horário').click();
            await notice(page, 'acabou de ser reservado');
        },
    },
];

const entrance = [
    access('login', '/login'),
    access('login-error', '/login', async (page) => {
        await page.getByLabel('E-mail').fill('nobody@example.com');
        await page.getByLabel('Senha').fill('wrong-password');
        await button(page, 'Entrar').click();
        await notice(page, 'E-mail ou senha incorretos.');
    }),
    access('login-loading', '/login', async (page) => {
        await hang(page);
        await page.getByLabel('E-mail').fill('nobody@example.com');
        await page.getByLabel('Senha').fill('wrong-password');
        await button(page, 'Entrar').click();
        await page.locator('[data-status]', { hasText: 'Carregando' }).waitFor();
    }),
    access('register', '/cadastro'),
    access('register-error', '/cadastro', async (page) => {
        for (const [label, value] of [['Nome completo', 'Ana'], ['E-mail', 'owner@studio.example'], ['Nome do negócio', 'Ateliê'], ['Endereço da sua página', 'www'], ['CPF ou CNPJ', '11111111111'], ['Celular', '11900000000'], ['Senha', 'short'], ['Repita a senha', 'other']]) {
            await page.getByLabel(label, { exact: true }).fill(value);
        }
        await button(page, 'Criar minha conta').click();
        await notice(page, 'Informe nome e sobrenome.');
    }),
    access('forgot-password', '/esqueci-senha'),
    access('forgot-password-sent', '/esqueci-senha', async (page) => {
        await page.getByLabel('Seu e-mail').fill('nobody@example.com');
        await button(page, 'Enviar o link').click();
        await notice(page, 'Se houver uma conta');
    }),
    access('reset-password', '/resetar-senha/abc?email=ana@example.com'),
    access('reset-password-error', '/resetar-senha/abc?email=ana@example.com', async (page) => {
        await page.getByLabel('Nova senha', { exact: true }).fill('new-password-1');
        await page.getByLabel('Repita a nova senha').fill('new-password-1');
        await button(page, 'Salvar').click();
        await notice(page, 'Este link venceu');
    }),
];

const today = [
    panel('today', '/dashboard'),
    panel('today-empty', '/dashboard', null, { slug: 'empty' }),
    panel('today-long', '/dashboard', null, { slug: 'long' }),
    panel('today-offline', '/agenda', async (page) => {
        await offline(page);
        await button(page, 'Próximo').click();
        await notice(page, 'Sem conexão com o servidor');
    }, { failing: true }),
    // Um negócio em que agora são 11 e pouco, para a linha de agora aparecer a qualquer hora em que o roteiro rode.
    panel('today-now', '/dashboard', (page) => page.locator('.board-now').waitFor(), { slug: 'noon' }),
];

const agenda = [
    panel('agenda', (scenario) => `/agenda?dia=${scenario.date}`),
    panel('agenda-week', (scenario) => `/agenda?dia=${scenario.date}&ver=semana`),
    panel('agenda-week-day-off', (scenario) => `/agenda?dia=${scenario.date}&ver=semana`, (page) => page.getByRole('heading', { name: /Folga$/ }).waitFor(), { slug: 'dayoff' }),
    panel('agenda-empty', '/agenda', null, { slug: 'empty' }),
    panel('agenda-free-day', (scenario) => `/agenda?dia=${shifted(scenario.date, 40)}`),
    panel('agenda-long', (scenario) => `/agenda?dia=${scenario.date}`, null, { slug: 'long' }),
    panel('agenda-day-off', (scenario) => `/agenda?dia=${scenario.date}`, async (page) => {
        await page.getByRole('heading', { name: /^Lia Prado\s+Folga$/ }).waitFor();
        await page.locator('.board-word', { hasText: 'Folga' }).waitFor();
        await page.locator('.board-word', { hasText: 'Fechado' }).waitFor();
    }, { slug: 'dayoff' }),
    panel('agenda-loading', '/agenda', async (page) => {
        await hang(page);
        await button(page, 'Próximo').click();
        await page.locator('[data-status]', { hasText: 'Carregando' }).waitFor();
    }),
    panel('agenda-sheet', (scenario) => `/agenda?dia=${scenario.date}`, async (page) => {
        await page.getByRole('link', { name: /^Rafael Souza/ }).click();
        await page.getByRole('dialog').getByRole('heading', { name: 'Reserva' }).waitFor();
    }),
    panel('agenda-sheet-cancelled', (scenario) => `/agenda?dia=${scenario.date}`, async (page) => {
        page.once('dialog', (dialog) => dialog.accept());
        await page.getByRole('link', { name: /^Júlia Ramos/ }).click();
        await page.getByRole('dialog').getByRole('button', { name: 'Cancelar reserva' }).click();
        await answer(page, 'Reserva cancelada.');
        await page.getByRole('link', { name: /^Júlia Ramos/, includeHidden: true }).waitFor({ state: 'detached' });
    }),
    panel('booking', (scenario) => `/agenda/${scenario.booking}`),
    panel('booking-long', (scenario) => `/agenda/${scenario.longBooking}`, null, { slug: 'long' }),
    panel('booking-cancelled', (scenario) => `/agenda/${scenario.cancelledBooking}`),
    panel('booking-reschedule', (scenario) => `/agenda/${scenario.booking}`, async (page, { scenario }) => {
        await button(page, 'Remarcar').click();
        await page.getByLabel('Novo dia').fill(scenario.date);
        await page.locator('button.slot-free').first().click();
        await button(page, /^Confirmar remarcação/).waitFor();
    }),
];

const customers = [
    panel('customers', '/clientes'),
    panel('customers-empty', '/clientes', null, { slug: 'empty' }),
    panel('customers-many', '/clientes', null, { slug: 'long' }),
    panel('customers-search-empty', '/clientes', async (page) => {
        await page.getByLabel('Buscar por nome, e-mail ou telefone').fill('ninguém assim');
        await notice(page, 'Nenhum cliente encontrado');
    }),
    panel('customer', '/clientes', (page) => drawer(page, 'Ana Lima', 'Cliente')),
    panel('customer-error', '/clientes', async (page) => {
        await drawer(page, 'Ana Lima', 'Cliente');
        await inDrawer(page, 'Telefone').fill('sem número');
        await submit(page, 'Salvar');
        await page.locator('#phone-error').waitFor();
    }),
    panel('customer-saved', '/clientes', async (page) => {
        await drawer(page, 'Bruno Reis', 'Cliente');
        await submit(page, 'Salvar');
        await answer(page, 'Cliente salvo.');
    }),
];

const offer = [
    panel('business', '/negocio'),
    panel('professionals', '/profissionais'),
    panel('professionals-empty', '/profissionais', null, { slug: 'empty' }),
    panel('professionals-long', '/profissionais', null, { slug: 'long' }),
    panel('professionals-inactive', '/profissionais', null, { slug: 'gone' }),
    panel('professional-new', '/profissionais', (page) => drawer(page, 'Novo profissional', 'Novo profissional')),
    panel('professional-error', '/profissionais', async (page) => {
        await drawer(page, 'Novo profissional', 'Novo profissional');
        await inDrawer(page, 'Nome').fill('   ');
        await submit(page, 'Salvar');
        await page.locator('#name-error').waitFor();
    }),
    panel('professional-procedure-gone', '/profissionais', async (page, { url }) => {
        await drawer(page, 'Editar', 'Editar profissional');
        const otherTab = await page.context().newPage();
        await otherTab.goto(url('dayoff', '/procedimentos'));
        await otherTab.getByRole('row', { name: /^Sobrancelha/ }).getByRole('button', { name: 'Apagar' }).click();
        await submit(otherTab, 'Apagar');
        await notice(otherTab, 'Alteração salva.');
        await otherTab.close();
        await submit(page, 'Salvar');
        await answer(page, 'A opção escolhida em "procedimento" não existe mais.');
    }, { slug: 'dayoff' }),
    panel('professional-saved', '/profissionais', async (page) => {
        await drawer(page, 'Editar', 'Editar profissional');
        await submit(page, 'Salvar');
        await answer(page, 'Profissional salvo.');
    }),
    panel('work-hours', '/profissionais', async (page) => {
        await page.getByRole('link', { name: 'Expediente' }).first().click();
        await page.getByRole('heading', { name: /^Expediente de/ }).waitFor();
    }),
    panel('work-hours-saved', '/profissionais', async (page) => {
        await openWorkHours(page);
        await button(page, 'Salvar expediente').click();
        await answer(page, 'Expediente salvo.');
    }),
    panel('work-hours-error', '/profissionais', async (page) => {
        await openWorkHours(page);
        await page.locator('[id="periods.0.0.starts"]').fill('10:00');
        await page.locator('[id="periods.0.0.ends"]').fill('09:00');
        await button(page, 'Salvar expediente').click();
        await answer(page, 'periods.0.0.ends');
    }),
    panel('procedures', '/procedimentos'),
    panel('procedures-empty', '/procedimentos', null, { slug: 'empty' }),
    panel('procedures-many', '/procedimentos', null, { slug: 'long' }),
    panel('procedures-search-empty', '/procedimentos', async (page) => {
        await page.getByLabel('Buscar por nome ou categoria').fill('nada disso');
        await notice(page, 'Nenhum procedimento encontrado');
    }),
    panel('procedure-new', '/procedimentos', (page) => drawer(page, 'Criar procedimento', 'Criar procedimento')),
    panel('procedure-error', '/procedimentos', async (page) => {
        await drawer(page, 'Criar procedimento', 'Criar procedimento');
        await inDrawer(page, 'Nome').fill('Corte');
        await inDrawer(page, 'Preço (R$)').fill('10');
        await submit(page, 'Salvar');
        await page.locator('#name-error').waitFor();
    }),
    panel('procedure-saved', '/procedimentos', async (page) => {
        await drawer(page, 'Editar', 'Editar procedimento');
        await slow(page);
        await submit(page, 'Salvar');
        // A folha fecha num segundo pedido: o aviso tem de continuar na página depois dela.
        await page.locator('dialog[open]').waitFor({ state: 'hidden' });
        await notice(page, 'Alteração salva.');
    }),
    panel('procedure-with-booking', '/procedimentos', async (page) => {
        await page.getByRole('row', { name: /^Corte/ }).getByRole('button', { name: 'Apagar' }).click();
        await notice(page, 'tem reservas');
    }),
    panel('categories', '/procedimentos', (page) => drawer(page, 'Categorias', 'Categorias')),
    panel('category-new', '/procedimentos', async (page) => {
        await drawer(page, 'Categorias', 'Categorias');
        await drawer(page, 'Criar categoria', 'Criar categoria');
    }),
    panel('products', '/produtos'),
    panel('products-empty', '/produtos', null, { slug: 'empty' }),
    panel('products-many', '/produtos', null, { slug: 'long' }),
    panel('product-new', '/produtos', (page) => drawer(page, 'Criar produto', 'Criar produto')),
    panel('product-categories', '/produtos', (page) => drawer(page, 'Categorias', 'Categorias')),
];

const hours = [
    panel('time-offs', '/folgas'),
    panel('time-offs-empty', '/folgas', null, { slug: 'empty' }),
    panel('time-off-new', '/folgas', (page) => drawer(page, 'Nova folga', 'Nova folga')),
    panel('time-off-saved', '/folgas', async (page, { scenario }) => {
        await drawer(page, 'Nova folga', 'Nova folga');
        await inDrawer(page, 'Primeiro dia').fill(scenario.date);
        await inDrawer(page, 'Último dia').fill(scenario.date);
        await submit(page, 'Salvar folga');
        await answer(page, 'Folga salva.');
    }, { slug: 'deadline' }),
    panel('blocks', '/bloqueios'),
    panel('blocks-empty', '/bloqueios', null, { slug: 'empty' }),
    panel('block-busy', '/bloqueios', async (page, { scenario }) => {
        await drawer(page, 'Novo bloqueio', 'Novo bloqueio');
        await inDrawer(page, 'Profissional').selectOption({ label: 'Lia Prado' });
        await inDrawer(page, 'Dia').fill(scenario.date);
        await inDrawer(page, 'Início').fill('10:30');
        await inDrawer(page, 'Fim').fill('11:00');
        await submit(page, 'Bloquear');
        await answer(page, 'Já há reserva ou bloqueio');
    }),
    panel('rules', '/regras'),
    panel('rules-saved', '/regras', async (page) => {
        await button(page, 'Salvar regras').click();
        await answer(page, 'Regras salvas.');
    }),
];

const account = [
    panel('users', '/usuarios'),
    panel('profile', '/perfil'),
    panel('profile-refused-after-saved', '/perfil', async (page) => {
        await page.waitForFunction(() => document.getElementById('name')?._x_model);
        await button(page, 'Salvar dados').click();
        await notice(page, 'Alteração salva.');
        await slow(page);
        await page.locator('#name').fill('   ');
        await button(page, 'Salvar dados').click();
        await page.locator('#name-error').waitFor();
        await page.waitForFunction(() => !document.querySelector('[data-status]:not(:empty)'), null, { timeout: 1_000 });
    }),
    panel('business-page', '/', (page) => drawer(page, 'Editar página', 'Página do negócio')),
    panel('drawer-offline', '/procedimentos', async (page) => {
        await drawer(page, 'Criar procedimento', 'Criar procedimento');
        await offline(page);
        await inDrawer(page, 'Nome').fill('Hidratação');
        await inDrawer(page, 'Preço (R$)').fill('10');
        await submit(page, 'Salvar');
        await page.getByRole('dialog').getByText('Sem conexão com o servidor').waitFor();
        // O aviso manda tocar de novo: o botão não pode ficar preso depois da falha.
        await page.getByRole('dialog').getByRole('button', { name: 'Salvar' }).and(page.locator(':enabled')).waitFor();
    }, { failing: true }),
    panel('admin', '/dashboard', null, { slug: '' }),
    panel('admin-businesses', '/tenants', null, { slug: '' }),
    panel('admin-users', '/usuarios', null, { slug: '' }),
];

export const panelScreens = [...home, ...entrance, ...today, ...agenda, ...customers, ...offer, ...hours, ...account];

/** Folhas e abas só com o teclado: o foco entra, fica dentro, sai com Esc e volta. */
export async function panelKeyboard(page, { url, scenario }, tabTo) {
    await signIn(page, url, 'studio');
    const inside = () => page.evaluate(() => Boolean(document.activeElement.closest('dialog[open]')));
    const onButton = (name) => page.waitForFunction((expected) => document.activeElement?.textContent.trim() === expected, name, { timeout: 5_000 }).catch(() => {
        throw new Error(`the focus did not go back to "${name}"`);
    });

    for (const [path, name] of [['/procedimentos', 'Criar procedimento'], ['/profissionais', 'Novo profissional'], ['/folgas', 'Nova folga']]) {
        await page.goto(url('studio', path));
        await tabTo(page, new RegExp(`^${name}$`));
        await page.keyboard.press('Enter');
        await page.getByRole('dialog').getByRole('heading').waitFor();
        await page.waitForFunction(() => Boolean(document.activeElement.closest('dialog[open]')), null, { timeout: 5_000 });
        for (let press = 0; press < 25; press++) {
            await page.keyboard.press('Tab');
            const isOutside = await page.evaluate(() => document.activeElement !== document.body && !document.activeElement.closest('dialog[open]'));
            if (isOutside) throw new Error(`the focus left the drawer on ${path}`);
        }
        await page.keyboard.press('Escape');
        await page.getByRole('dialog').waitFor({ state: 'hidden' });
        await onButton(name);
        await page.keyboard.press('Enter');
        await page.getByRole('dialog').getByRole('heading').waitFor();
        if (!(await inside())) await page.waitForFunction(() => Boolean(document.activeElement.closest('dialog[open]')), null, { timeout: 5_000 });
        await page.keyboard.press('Escape');
        await page.getByRole('dialog').waitFor({ state: 'hidden' });
    }

    // A folha da reserva abre pela agenda e devolve o foco ao horário tocado.
    await page.goto(url('studio', `/agenda?dia=${scenario.date}`));
    await tabTo(page, /^Rafael Souza/);
    await page.keyboard.press('Enter');
    await page.getByRole('dialog').getByRole('heading', { name: 'Reserva' }).waitFor();
    await page.keyboard.press('Escape');
    await page.getByRole('dialog').waitFor({ state: 'hidden' });
    await page.waitForFunction(() => /^Rafael Souza/.test(document.activeElement?.textContent.trim()), null, { timeout: 5_000 });

    // Salvar não devolve o foco ao começo da página: ele vai para o aviso, e o Tab seguinte volta ao botão.
    await page.goto(url('studio', '/regras'));
    await tabTo(page, /^Salvar regras$/);
    await page.keyboard.press('Enter');
    await answer(page, 'Regras salvas.');
    await tabTo(page, /^Salvar regras$/, 1);

    await page.goto(url('studio', '/dashboard'));
    await tabTo(page, /^Clientes$/);
    await page.keyboard.press('Enter');
    await heading(page, 'Clientes');
}

/** O Livewire guarda o HTML da página para o "voltar": nenhum <dialog> pode reaparecer aberto fora do modo modal. */
export async function panelHistory(page, { url }) {
    await signIn(page, url, 'studio');
    const errors = [];
    page.on('pageerror', (error) => errors.push(error.message));
    const follow = async (name) => {
        await page.getByRole('link', { name, exact: name !== 'Procedimentos' && name !== 'Folgas' }).first().click();
        await heading(page, name);
    };
    const check = async (moment, isOpen = false) => {
        if (await page.locator('dialog[open]:not(:modal)').count()) throw new Error(`${moment}: a <dialog> was left open outside modal mode`);
        if (Boolean(await page.locator('dialog[open]').count()) !== isOpen) throw new Error(`${moment}: wrong number of open sheets`);
        if (errors.length) throw new Error(`${moment}: ${errors[0]}`);
    };

    await page.goto(url('studio', '/negocio'));
    await follow('Clientes');
    await page.goBack();
    await heading(page, 'Negócio');
    await check('link and back');

    for (const [link, trigger] of [['Procedimentos', 'Criar procedimento'], ['Folgas', 'Nova folga']]) {
        await follow(link);
        await drawer(page, trigger, trigger);
        await page.goBack();
        await heading(page, 'Negócio');
        await check(`back with the sheet "${trigger}" open`);

        // Na volta para frente a folha reaparece: tem de ser modal e sair com Esc.
        await page.goForward();
        await page.locator('dialog[open]:modal').getByRole('heading', { name: trigger }).waitFor();
        await check(`forward to the sheet "${trigger}"`, true);
        await page.keyboard.press('Escape');
        await page.locator('dialog[open]').waitFor({ state: 'detached' });
        await page.goBack();
        await heading(page, 'Negócio');
    }
}
