import { createReadStream, existsSync, mkdirSync, readFileSync, statSync } from 'node:fs';
import { createServer } from 'node:http';
import { extname, join, normalize } from 'node:path';
import { audit, inspect } from './inspect.mjs';
import { EVIDENCE_WIDTHS, freePort, launch, root, selection } from './server.mjs';

// Abre site/ no Chromium, no Firefox e no WebKit, em seis larguras, nos dois temas, com e sem movimento.
// Para investigar uma falha: node qa/site.mjs firefox 320
const folder = join(root, 'site');
const evidence = join(root, 'docs/evidencias/design');
const REPOSITORY = 'https://github.com/edsuuu/hourpeg';
const PRODUCT = 'hourpeg';
const { engines, widths } = selection();
const VISIT_SECONDS = 60;
const TYPES = {
    '.html': 'text/html; charset=utf-8',
    '.css': 'text/css',
    '.js': 'text/javascript',
    '.svg': 'image/svg+xml',
    '.png': 'image/png',
    '.webm': 'video/webm',
    '.mp4': 'video/mp4',
    '.woff2': 'font/woff2',
    '.txt': 'text/plain; charset=utf-8',
};

/** Servidor de arquivos com Range, sem o qual o WebKit não toca vídeo. */
function serve(request, response) {
    const path = decodeURIComponent(new URL(request.url, 'http://localhost').pathname);
    const file = join(folder, normalize(path.endsWith('/') ? `${path}index.html` : path));
    if (!file.startsWith(folder) || !existsSync(file)) {
        response.writeHead(404).end();

        return;
    }

    const { size } = statSync(file);
    const range = /bytes=(\d*)-(\d*)/.exec(request.headers.range ?? '');
    let start = 0;
    let end = size - 1;
    if (range) {
        start = range[1] ? Number(range[1]) : size - Number(range[2]);
        end = range[1] && range[2] ? Math.min(Number(range[2]), size - 1) : size - 1;
        response.setHeader('Content-Range', `bytes ${start}-${end}/${size}`);
    }
    response.writeHead(range ? 206 : 200, {
        'Content-Type': TYPES[extname(file)] ?? 'application/octet-stream',
        'Content-Length': end - start + 1,
        'Accept-Ranges': 'bytes',
    });
    createReadStream(file, { start, end }).pipe(response);
}

/** O vídeo carrega, tem capa e controle, e não toca sozinho. */
async function inspectVideo(page) {
    const video = page.locator('video');
    await video.scrollIntoViewIfNeeded();
    await page.waitForFunction(() => document.querySelector('video').readyState >= 1, null, { timeout: 15_000 });
    const problems = await video.evaluate((element) => [
        ...(element.controls ? [] : ['video without a control to stop it']),
        ...(element.poster ? [] : ['video without a poster']),
        ...(element.paused ? [] : ['video playing by itself']),
    ]);
    await page.evaluate(() => scrollTo(0, 0));

    return problems;
}

/** Reserva de verdade: a página não rola, o comprovante e a anotação aparecem, e o segundo cliente é recusado. */
async function book(page, press) {
    const problems = [];
    const isInView = (selector) => page.locator(selector).first().evaluate((element) => {
        const { top, bottom } = element.getBoundingClientRect();

        return element.checkVisibility() && top >= 0 && bottom <= innerHeight;
    });
    await page.evaluate(() => scrollTo(0, 0));
    if (!(await isInView('.steps button'))) problems.push('the button to book is out of the first view');
    await page.locator('#service').selectOption('120');
    if ((await page.locator('.unfit').count()) < 2) problems.push('a longer service still fits everywhere');
    await page.locator('#service').selectOption('45');
    await press(page.locator('.time input[value="14:00"]'));
    const before = await page.evaluate(() => scrollY);
    await press(page.getByRole('button', { name: 'Reservar 14:00', exact: true }));
    if ((await page.evaluate(() => scrollY)) !== before) problems.push('booking scrolled the page');
    for (const [selector, what] of [['.receipt h3', 'receipt'], ['.receipt .hour', 'booked time'], ['.note', 'note of the business']]) {
        if (!(await isInView(selector))) problems.push(`the ${what} is out of view`);
    }
    if ((await page.locator('.hour').allTextContents()).some((text) => text !== '14:00')) problems.push('the receipts do not agree on the time');
    await press(page.getByRole('button', { name: 'Reservar 14:00 como Bruno' }));
    if (!(await page.getByText('acabou de ser reservado').first().isVisible())) problems.push('the second customer was not refused');

    return problems;
}

/** Link para o repositório é conferido contra os arquivos locais, inclusive o título do README. */
async function inspectLinks(page, address) {
    const slug = (heading) => heading.toLowerCase().replace(/[^\p{L}\p{N} -]/gu, '').replace(/ /g, '-');
    const problems = [];
    const hrefs = await page.locator('a[href]').evaluateAll((links) => links.map((link) => link.getAttribute('href')));
    for (const href of hrefs) {
        if (href.startsWith('#')) {
            if (!(await page.locator(`[id="${href.slice(1)}"]`).count())) problems.push(`missing anchor: ${href}`);
        } else if (href.startsWith(REPOSITORY)) {
            const [path, anchor] = href.slice(REPOSITORY.length).split('#');
            const file = path.replace(/^\/blob\/main\//, '') || 'README.md';
            if (!existsSync(join(root, file))) problems.push(`link to a missing file: ${href}`);
            else if (anchor && ![...readFileSync(join(root, file), 'utf8').matchAll(/^#+ (.+)$/gm)].some(([, heading]) => slug(heading) === anchor)) {
                problems.push(`missing heading in ${file}: ${anchor}`);
            }
        } else if (/^https?:/.test(href) || !(await fetch(new URL(href, address))).ok) {
            problems.push(`unchecked or broken link: ${href}`);
        }
    }

    const title = await page.title();
    const headline = await page.locator('h1').allTextContents();
    for (const [where, text] of [['title', title], ['h1', headline.join(' ')]]) {
        if (text.split(PRODUCT).length !== 2) problems.push(`${where} does not have the product name once: ${text}`);
    }

    return problems;
}

/** Tab por todos os links, botões e campos, conferindo que o foco aparece. O WebKit só para em link com Alt. */
async function inspectKeyboard(page, engine) {
    const total = await page.locator('a[href], button, select, input:checked').filter({ visible: true }).count();
    const reached = new Set();
    const problems = [];
    for (let press = 0; press < total + 10 && reached.size < total; press++) {
        await page.keyboard.press(engine === 'webkit' ? 'Alt+Tab' : 'Tab');
        const focused = await page.evaluate(() => {
            const element = document.activeElement;
            const style = getComputedStyle(element);

            return {
                index: [...document.querySelectorAll('a[href], button, select, input:checked')].filter((control) => control.checkVisibility()).indexOf(element),
                isVisible: element === document.body || (style.outlineStyle !== 'none' && parseFloat(style.outlineWidth) >= 2),
                tag: element.localName,
                text: element.textContent.trim().slice(0, 40),
            };
        });
        if (!focused.isVisible) problems.push(`invisible focus on <${focused.tag}> ${focused.text}`);
        if (focused.index >= 0) reached.add(focused.index);
    }
    if (reached.size < total) problems.push(`the keyboard reaches ${reached.size} of ${total} controls`);

    return problems;
}

if (!existsSync(join(folder, 'index.html'))) throw new Error('site/index.html is missing.');
const port = await freePort();
const server = createServer(serve).listen(port, '127.0.0.1');
const address = `http://127.0.0.1:${port}/`;
const failures = new Set();
let loads = 0;

/** Abre a página num contexto novo, anotando erro de console, resposta de erro e pedido a outro domínio. */
async function visit(browser, label, options, work) {
    // Um navegador travado não responde nem a fechar: sem prazo, a execução ficaria parada para sempre.
    const giveUp = setTimeout(() => {
        console.error([...failures, `${label}: stuck for ${VISIT_SECONDS} s`].join('\n'));
        process.exit(1);
    }, VISIT_SECONDS * 1000);
    const context = await browser.newContext({ locale: 'pt-BR', ...options });
    const page = await context.newPage();
    page.on('console', (message) => {
        if (message.type() === 'error') failures.add(`${label}: console: ${message.text()}`);
    });
    page.on('pageerror', (error) => failures.add(`${label}: script: ${error.message}`));
    page.on('request', (request) => {
        // blob: e data: são os controles de vídeo do próprio navegador, sem sair da máquina.
        if (!request.url().startsWith(address) && !/^(blob|data):/.test(request.url())) failures.add(`${label}: request to another domain: ${request.url()}`);
    });
    page.on('response', (response) => {
        if (response.status() >= 400) failures.add(`${label}: ${response.status()} at ${response.url()}`);
    });
    try {
        await page.goto(address, { waitUntil: 'load' });
        // Sem JavaScript, o Firefox nunca resolve uma promessa da página.
        if (options.javaScriptEnabled !== false) await page.evaluate(() => document.fonts.ready);
        for (const problem of await work(page)) failures.add(`${label}: ${problem}`);
        loads++;
    } catch (error) {
        failures.add(`${label}: ${error.message.split('\n')[0]}`);
    }
    await context.close();
    clearTimeout(giveUp);
}

mkdirSync(evidence, { recursive: true });
try {
    for (const engine of engines) {
        const browser = await launch(engine);
        for (const width of widths) {
            const viewport = { width, height: width < 768 ? 812 : 900 };
            for (const colorScheme of ['light', 'dark']) {
                for (const reducedMotion of ['no-preference', 'reduce']) {
                    const label = `${engine} ${width} ${colorScheme} ${reducedMotion}`;
                    const theme = colorScheme === 'dark' ? '-dark' : '';
                    const photograph = (page, name, fullPage) => engine === 'chromium' && reducedMotion === 'reduce' && EVIDENCE_WIDTHS.includes(width)
                        && page.screenshot({ path: join(evidence, `${name}-${width}${theme}.jpg`), type: 'jpeg', quality: 80, fullPage });
                    const check = async (page) => {
                        if (reducedMotion !== 'reduce') await page.evaluate(() => Promise.allSettled(document.getAnimations().map((animation) => animation.finished)));
                        const found = [...(await audit(page, label)), ...(await inspect(page, width < 1024 ? 44 : 24))];
                        const isMoving = await page.evaluate(() => document.getAnimations().some((animation) => animation.playState === 'running'));

                        return reducedMotion === 'reduce' && isMoving ? [...found, 'animation with reduced motion'] : found;
                    };
                    await visit(browser, label, { viewport, colorScheme, reducedMotion }, async (page) => {
                        const problems = [...(await inspectVideo(page)), ...(await check(page))];
                        await photograph(page, 'site', true);
                        problems.push(...(await book(page, (locator) => locator.click())));
                        await page.evaluate(() => scrollTo(0, 0));
                        await photograph(page, 'site-booked', false);

                        return [...problems, ...(await check(page))];
                    });
                }
            }
            await visit(browser, `${engine} ${width} keyboard`, { viewport }, async (page) => [
                ...(await inspectKeyboard(page, engine)),
                ...(await inspectLinks(page, address)),
                ...(await book(page, async (locator) => {
                    await locator.focus();
                    await page.keyboard.press('Space');
                })),
            ]);
            await visit(browser, `${engine} ${width} without JavaScript`, { viewport, javaScriptEnabled: false }, async (page) => {
                const problems = await inspect(page, width < 1024 ? 44 : 24);
                for (const selector of ['h1', '.receipt', '.note', '.refusal', '.ticket', 'video']) {
                    if (!(await page.locator(selector).isVisible())) problems.push(`hidden without JavaScript: ${selector}`);
                }

                return problems;
            });
        }
        await browser.close();
    }
} finally {
    server.close();
}

if (failures.size) {
    console.error([...failures].join('\n'));
    process.exit(1);
}
console.log(`${loads} loads of site/ in ${engines.join(', ')} without a failure.`);
