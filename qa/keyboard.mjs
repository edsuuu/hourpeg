import { panelHistory, panelKeyboard } from './panel.mjs';
import { openContext, selection, withProduct } from './server.mjs';

// O que só dá para conferir usando: teclado, foco, voltar do navegador e movimento.
// Para uma parte: node qa/keyboard.mjs webkit 375
const { engines, widths } = selection();
const failures = [];

/** Tab até o elemento em foco ter o nome pedido, conferindo que o foco aparece. */
async function reach(page, name, key, presses = 80) {
    for (let press = 0; press < presses; press++) {
        await page.keyboard.press(key);
        const focused = await page.evaluate(() => {
            const element = document.activeElement;
            const style = getComputedStyle(element);

            return {
                name: element.getAttribute('aria-label') ?? element.labels?.[0]?.textContent ?? element.textContent,
                isVisible: element === document.body || (style.outlineStyle !== 'none' && parseFloat(style.outlineWidth) >= 2),
            };
        });
        if (!focused.isVisible) throw new Error(`invisible focus on "${focused.name.trim()}"`);
        if (name.test(focused.name.trim())) return;
    }
    throw new Error(`the keyboard does not reach ${name}`);
}

async function focusedHeading(page, text) {
    await page.waitForFunction((expected) => document.activeElement?.textContent.trim() === expected, text);
}

/** Reserva e cancela sem tocar no mouse, com o foco indo para o título de cada etapa. */
async function keyboardOnly(page, { url, scenario }, tabTo) {
    await page.goto(url('studio'));
    await tabTo(page, /^Agendar horário$/);
    await page.keyboard.press('Enter');
    await page.waitForURL('**/c/agendar');
    for (const [choice, next] of [[/^Barba/, 'Com quem?'], [/^Caio Nunes$/, 'Que dia?'], [/^\D+, \d+ de/, 'Que horas?'], [/^\d\d:\d\d$/, 'Seus dados']]) {
        await tabTo(page, choice);
        await page.keyboard.press('Enter');
        await focusedHeading(page, next);
    }
    for (const [label, value] of [[/^Nome$/, 'Ana Lima'], [/^Telefone$/, '(92) 90000-0001'], [/^E-mail$/, 'ana@example.com']]) {
        await tabTo(page, label);
        await page.keyboard.type(value);
    }
    await page.keyboard.press('Enter');
    await focusedHeading(page, 'Horário reservado');

    await page.goto(scenario.toCancel);
    await tabTo(page, /^Cancelar reserva$/);
    await page.keyboard.press('Enter');
    await tabTo(page, /^Sim, cancelar$/);
    await page.keyboard.press('Enter');
    await page.getByRole('heading', { name: 'Reserva cancelada' }).waitFor();
    await focusedHeading(page, 'Detalhes');
}

/** Com movimento reduzido, nada anima; sem a preferência, a peça da régua anima. */
async function motion(page, { scenario }) {
    for (const [reducedMotion, isAnimated] of [['reduce', false], ['no-preference', true]]) {
        await page.emulateMedia({ reducedMotion });
        await page.goto(scenario.long);
        const animation = await page.locator('.piece-block').first().evaluate((element) => getComputedStyle(element).animationName);
        if ((animation !== 'none') !== isAnimated) throw new Error(`with ${reducedMotion}: ${animation}`);
    }
}

for (const engine of engines) {
    for (const width of widths) {
        await withProduct(engine, async ({ browser, ...tools }) => {
            const attempt = async (name, script) => {
                const { context } = await openContext(browser, { viewport: { width, height: 812 } });
                const page = await context.newPage();
                page.setDefaultTimeout(15_000);
                await script(page).catch((error) => failures.push(`${engine} ${width} ${name}: ${error.message.split('\n')[0]}`));
                await context.close();
            };
            // O WebKit só para em link com Alt.
            const tabTo = (page, name, presses) => reach(page, name, engine === 'webkit' ? 'Alt+Tab' : 'Tab', presses);

            await attempt('booking keyboard', (page) => keyboardOnly(page, tools, tabTo));
            await attempt('panel keyboard', (page) => panelKeyboard(page, tools, tabTo));
            await attempt('panel history', (page) => panelHistory(page, tools));
            await attempt('motion', (page) => motion(page, tools));
        });
    }
}

if (failures.length) {
    console.error(failures.join('\n'));
    process.exit(1);
}
console.log(`Keyboard, focus, history and motion in ${engines.join(', ')} at ${widths.join(', ')} px, without a failure.`);
