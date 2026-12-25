const DESIGN_SYSTEM = new URL('../docs/design-system.html', import.meta.url).href;
const LOGO = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 80 80"><rect width="80" height="80" fill="#DCEAFE"/><path d="M40 14v52M14 40h52" stroke="#043873" stroke-width="12"/></svg>';

const heading = (page, name) => page.getByRole('heading', { name, exact: true }).waitFor();

export async function chooseDay(page, scenario) {
    const label = new Intl.DateTimeFormat('pt-BR', { weekday: 'long', day: 'numeric', month: 'long', timeZone: 'UTC' }).format(new Date(scenario.date));
    await page.getByRole('button', { name: label, exact: true }).click();
    await heading(page, 'Que horas?');
}

async function start(page, url, slug = 'studio') {
    await page.goto(url(slug, '/c/agendar'));
}

async function untilDay(page, { url, scenario }) {
    await start(page, url);
    await page.getByRole('button', { name: /^Corte/ }).click();
    await page.getByRole('button', { name: 'Lia Prado' }).click();
    await heading(page, 'Que dia?');
}

async function untilTime(page, tools) {
    await untilDay(page, tools);
    await chooseDay(page, tools.scenario);
}

const freeSlots = (page) => page.locator('button.slot-free');

async function untilDetails(page, tools) {
    await untilTime(page, tools);
    await freeSlots(page).first().click();
    await heading(page, 'Seus dados');
}

async function fill(page) {
    await page.getByLabel('Nome').fill('Ana Lima');
    await page.getByLabel('Telefone').fill('(92) 90000-0001');
    await page.getByLabel('E-mail').fill('ana@example.com');
}

async function reschedule(page, { scenario }) {
    await page.goto(scenario.open);
    await page.getByRole('button', { name: 'Remarcar' }).click();
    await heading(page, 'Que dia?');
}

async function confirmCancel(page) {
    await page.getByRole('button', { name: 'Cancelar reserva' }).click();
    await page.getByRole('button', { name: 'Sim, cancelar' }).click();
}

/** Depois de confirmar, a pessoa vê o resultado sem rolar: a etapa nova começa no topo. */
async function inFirstView(page, ...locators) {
    for (const locator of locators) {
        const { y, height } = await locator.boundingBox();
        if (y < 0 || y + height > page.viewportSize().height) throw new Error(`out of the first view: ${await locator.textContent()}`);
    }
}

/** O aviso está dentro da tela, sem nada por cima, e o foco voltou para o botão que abriu a janela. */
async function noticeInSight(page, text) {
    const notice = page.getByText(text);
    await notice.waitFor();
    const { isOnTop, focused } = await notice.evaluate(async (element) => {
        await new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve)));
        const { x, y, width, height } = element.getBoundingClientRect();

        return {
            isOnTop: element.contains(document.elementFromPoint(x + width / 2, y + height / 2)),
            focused: document.activeElement.textContent.trim(),
        };
    });
    if (!isOnTop) throw new Error(`hidden notice: ${text}`);
    if (focused !== 'Cancelar reserva') throw new Error(`focus lost on "${focused.slice(0, 40)}"`);
}

function rendered(name) {
    return {
        name,
        isEmail: name.startsWith('email-'),
        open: async (page, { url, scenario }) => {
            const address = url('studio', `/qa/${name}`);
            await page.route(address, (route) => route.fulfill({ contentType: 'text/html; charset=utf-8', body: scenario.pages[name].replaceAll(/http:\/\/localhost:\d+\/build/g, '/build') }));
            await page.goto(address);
        },
    };
}

/** As telas do cliente, cada uma com o caminho até ela. `failing` marca as que provocam erro de propósito. */
export const publicScreens = [
    { name: 'business', open: (page, { url }) => page.goto(url('studio')) },
    { name: 'business-empty', open: (page, { url }) => page.goto(url('empty')) },
    {
        name: 'business-long',
        open: async (page, { url }) => {
            await page.route('**/storage/logos/**', (route) => route.fulfill({ contentType: 'image/svg+xml', body: LOGO }));
            await page.goto(url('long'));
        },
    },
    { name: 'service', open: (page, { url }) => start(page, url) },
    { name: 'service-empty', open: (page, { url }) => start(page, url, 'empty') },
    { name: 'service-long', open: (page, { url }) => start(page, url, 'long') },
    {
        name: 'professional',
        open: async (page, { url }) => {
            await start(page, url);
            await page.getByRole('button', { name: /^Corte/ }).click();
            await heading(page, 'Com quem?');
        },
    },
    {
        name: 'professional-long',
        open: async (page, { url }) => {
            await start(page, url, 'long');
            await page.getByRole('button', { name: /^Sessão 1 / }).click();
            await heading(page, 'Com quem?');
        },
    },
    { name: 'day', open: untilDay },
    {
        name: 'day-empty',
        open: async (page, { url }) => {
            await start(page, url, 'full');
            await page.getByRole('button', { name: /^Barba/ }).click();
            await page.getByText('Nenhum horário livre').waitFor();
        },
    },
    { name: 'time', open: untilTime },
    {
        name: 'time-long',
        open: async (page, { url, scenario }) => {
            await start(page, url, 'long');
            await page.getByRole('button', { name: /^Sessão 1 / }).click();
            await page.getByRole('button', { name: 'Rute' }).click();
            await chooseDay(page, scenario);
        },
    },
    {
        name: 'time-loading',
        open: async (page, tools) => {
            await untilTime(page, tools);
            await page.route(/livewire.*update/, () => {});
            await freeSlots(page).first().click();
            await page.locator('[data-status]', { hasText: 'Carregando' }).waitFor();
        },
    },
    {
        name: 'time-offline',
        failing: true,
        open: async (page, tools) => {
            await untilTime(page, tools);
            await page.route(/livewire.*update/, (route) => route.abort());
            await freeSlots(page).first().click();
            await page.getByText('Sem conexão com o servidor').waitFor();
            await inFirstView(page, page.getByText('Sem conexão com o servidor'));
        },
    },
    {
        name: 'time-expired-page',
        failing: true,
        open: async (page, tools) => {
            await untilTime(page, tools);
            await page.route(/livewire.*update/, (route) => route.fulfill({ status: 419, body: '' }));
            await freeSlots(page).first().click();
            await page.getByText('A página ficou aberta por muito tempo').waitFor();
        },
    },
    { name: 'details', open: untilDetails },
    {
        name: 'details-error',
        open: async (page, tools) => {
            await untilDetails(page, tools);
            await page.getByLabel('Telefone').fill('abc');
            await page.getByRole('button', { name: /^Confirmar às/ }).click();
            await page.locator('#name-error').waitFor();
        },
    },
    {
        name: 'time-lost',
        open: async (page, tools) => {
            await untilTime(page, tools);
            await freeSlots(page).first().click();
            await heading(page, 'Seus dados');
            await fill(page);

            const rival = await page.context().newPage();
            await untilDetails(rival, tools);
            await fill(rival);
            await rival.getByRole('button', { name: /^Confirmar às/ }).click();
            await heading(rival, 'Horário reservado');
            await rival.close();

            await page.getByRole('button', { name: /^Confirmar às/ }).click();
            await page.getByText('acabou de ser reservado').waitFor();
        },
    },
    {
        name: 'details-limit',
        open: async (page, tools) => {
            await start(page, tools.url, 'limited');
            await page.getByRole('button', { name: /^Banho/ }).click();
            await chooseDay(page, tools.scenario);
            await freeSlots(page).first().click();
            await heading(page, 'Seus dados');
            await fill(page);
            await page.getByRole('button', { name: /^Confirmar às/ }).click();
            await page.getByText('Espere um minuto').waitFor();
        },
    },
    {
        name: 'confirmed',
        open: async (page, tools) => {
            await untilTime(page, tools);
            await freeSlots(page).last().click();
            await heading(page, 'Seus dados');
            await fill(page);
            await page.getByRole('button', { name: /^Confirmar às/ }).click();
            await heading(page, 'Horário reservado');
            await inFirstView(page, page.getByRole('heading', { name: 'Horário reservado' }), page.locator('.text-hour'));
        },
    },
    { name: 'booking', open: (page, { scenario }) => page.goto(scenario.open) },
    { name: 'booking-long', open: (page, { scenario }) => page.goto(scenario.long) },
    { name: 'booking-cancelled', open: (page, { scenario }) => page.goto(scenario.cancelled) },
    { name: 'booking-past-deadline', open: (page, { scenario }) => page.goto(scenario.late) },
    { name: 'booking-professional-gone', open: (page, { scenario }) => page.goto(scenario.gone) },
    {
        name: 'cancel',
        open: async (page, { scenario }) => {
            await page.goto(scenario.open);
            await page.getByRole('button', { name: 'Cancelar reserva' }).click();
            await heading(page, 'Cancelar esta reserva?');
        },
    },
    {
        name: 'cancel-offline',
        failing: true,
        open: async (page, { scenario }) => {
            const offline = 'Sem conexão com o servidor';
            await page.goto(scenario.open);
            await page.route(/livewire.*update/, (route) => route.abort());
            await confirmCancel(page);
            await noticeInSight(page, offline);
            await page.getByRole('button', { name: 'Fechar' }).click();
            await page.getByText(offline).waitFor({ state: 'detached' });
            await confirmCancel(page);
            await noticeInSight(page, offline);
        },
    },
    {
        name: 'cancel-expired-page',
        failing: true,
        open: async (page, { scenario }) => {
            const expired = 'A página ficou aberta por muito tempo';
            await page.goto(scenario.open);
            await page.route(/livewire.*update/, (route) => route.fulfill({ status: 419, body: '' }));
            await confirmCancel(page);
            await noticeInSight(page, expired);
            await Promise.all([page.waitForEvent('load'), page.getByRole('button', { name: 'Recarregar' }).click()]);
            await page.getByText(expired).waitFor({ state: 'detached' });
            await confirmCancel(page);
            await noticeInSight(page, expired);
        },
    },
    {
        name: 'cancel-failure',
        open: async (page, { scenario }) => {
            await page.setViewportSize({ ...page.viewportSize(), height: 600 });
            await page.goto(scenario.broken);
            await confirmCancel(page);
            await noticeInSight(page, 'Não foi possível concluir agora');
        },
    },
    {
        name: 'reschedule-time',
        open: async (page, tools) => {
            await reschedule(page, tools);
            await chooseDay(page, tools.scenario);
        },
    },
    {
        name: 'reschedule-confirm',
        open: async (page, tools) => {
            await reschedule(page, tools);
            await chooseDay(page, tools.scenario);
            await freeSlots(page).first().click();
            await heading(page, 'Trocar para este horário?');
        },
    },
    {
        name: 'rescheduled',
        open: async (page, tools) => {
            await reschedule(page, tools);
            await chooseDay(page, tools.scenario);
            await freeSlots(page).first().click();
            await page.getByRole('button', { name: 'Confirmar remarcação' }).click();
            await page.getByText('Horário remarcado.').waitFor();
        },
    },
    { name: 'design-system', open: (page) => page.goto(DESIGN_SYSTEM) },
    { name: 'error-404', failing: true, open: (page, { url }) => page.goto(url('studio', '/r/missing/abc')) },
    ...['error-403', 'error-419', 'error-429', 'error-500', 'error-503', 'email-confirmed', 'email-business', 'email-cancelled', 'email-password'].map(rendered),
];
