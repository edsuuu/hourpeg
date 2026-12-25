import { mkdirSync } from 'node:fs';
import { join } from 'node:path';
import { audit, inspect } from './inspect.mjs';
import { panelScreens } from './panel.mjs';
import { publicScreens } from './public.mjs';
import { EVIDENCE_WIDTHS, openContext, root, selection, withProduct } from './server.mjs';

// Todas as telas do produto, nos três navegadores, em seis larguras e nos dois temas.
// Para uma parte: node qa/screens.mjs panel firefox 320 (cada parâmetro é opcional e aceita mais de um valor).
// SCREEN=agenda filtra pelo nome da tela, para investigar uma falha.
const GROUPS = { public: publicScreens, panel: panelScreens };
const THEMES = ['light', 'dark'];
const folder = join(root, 'docs/evidencias/design');

const { groups, engines, widths } = selection(Object.keys(GROUPS));
const screens = groups
    .flatMap((group) => GROUPS[group].map((screen) => ({ ...screen, name: `${screen.prefix ?? group}-${screen.name}` })))
    .filter(({ name }) => name.includes(process.env.SCREEN ?? ''));
if (!screens.length) {
    console.error(`No screen with the name ${process.env.SCREEN}.`);
    process.exit(1);
}
const failures = [];
mkdirSync(folder, { recursive: true });

/**
 * O Firefox automatizado às vezes entrega só o soltar do mouse, sem o apertar (5 vezes em 12 mil), e nada acontece na
 * tela. Só esse caso repete a visita; qualquer outra falha vale na primeira.
 */
function watchLostPress() {
    let isPressed = false;
    addEventListener('mousedown', () => (isPressed = true), true);
    addEventListener('mouseup', () => {
        window.hasLostPress ||= !isPressed;
        isPressed = false;
    }, true);
}

async function visit(browser, tools, screen, engine, width, isRepeat = false) {
    const label = `${engine} ${width} ${screen.name}`;
    const height = width < 768 ? 812 : 900;
    const { context, problems } = await openContext(browser, { viewport: { width, height }, reducedMotion: 'reduce', colorScheme: 'light' });
    await context.addInitScript(watchLostPress);
    const page = await context.newPage();
    page.setDefaultTimeout(15_000);
    try {
        await screen.open(page, tools);
        await page.evaluate(() => document.fonts.ready);
        const found = screen.failing ? [] : [...problems];
        for (const colorScheme of screen.isEmail ? ['light'] : THEMES) {
            await page.emulateMedia({ colorScheme });
            found.push(...(await audit(page, label)).map((problem) => `${colorScheme}: ${problem}`));
        }

        // A tela inteira de uma vez: o que a janela corta também é conferido e fotografado.
        await page.mouse.move(0, 0);
        const pageHeight = await page.evaluate(() => Math.max(document.documentElement.scrollHeight, (document.querySelector('dialog:modal')?.scrollHeight ?? 0) + 24));
        await page.setViewportSize({ width, height: Math.max(height, pageHeight) });
        // Ferramenta de e-mail tem link no meio do texto; no computador vale o alvo de 24 px.
        found.push(...(await inspect(page, screen.isEmail ? 0 : width < 1024 ? 44 : 24)));
        failures.push(...found.map((problem) => `${label}: ${problem}`));

        if (engine === 'chromium' && EVIDENCE_WIDTHS.includes(width)) {
            for (const colorScheme of screen.isEmail ? ['light'] : THEMES) {
                await page.emulateMedia({ colorScheme });
                await page.screenshot({ path: join(folder, `${screen.name}-${width}${colorScheme === 'dark' ? '-dark' : ''}.jpg`), type: 'jpeg', quality: 70 });
            }
        }
    } catch (error) {
        if (!isRepeat && await page.evaluate(() => window.hasLostPress).catch(() => false)) {
            console.warn(`${label}: the browser lost a mouse press, visiting again`);
            await context.close();

            return visit(browser, tools, screen, engine, width, true);
        }
        failures.push(`${label}: ${error.message.split('\n')[0]}`);
    }
    await context.close();
}

for (const engine of engines) {
    // Um produto novo por largura: os roteiros remarcam e bloqueiam, e a largura seguinte partiria desse estado.
    for (const width of widths) {
        await withProduct(engine, async ({ browser, ...tools }) => {
            for (const screen of screens) await visit(browser, tools, screen, engine, width);
        });
    }
}

if (failures.length) {
    console.error(failures.join('\n'));
    process.exit(1);
}
console.log(`${screens.length} screens in ${engines.join(', ')} at ${widths.join(', ')} px, light and dark, without a failure.`);
