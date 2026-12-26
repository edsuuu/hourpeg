import { createReadStream, existsSync, mkdirSync, readFileSync, statSync } from 'node:fs';
import { createServer } from 'node:http';
import { extname, join, normalize } from 'node:path';
import { audit, inspect } from './inspect.mjs';
import { EVIDENCE_WIDTHS, freePort, launch, root, selection } from './server.mjs';

// Abre site/ no Chromium, no Firefox e no WebKit, em seis larguras, com movimento e tema escuro, com movimento reduzido
// e tema claro, pelo teclado, sem WebGL e sem JavaScript, e faz a reserva inteira em cada uma. A página tem um tema só.
// Para investigar uma falha: node qa/site.mjs firefox 320
const folder = join(root, 'site');
const evidence = join(root, 'docs/evidencias/design');
const REPOSITORY = 'https://github.com/edsuuu/hourpeg';
const PRODUCT = 'hourpeg';
const { engines, widths } = selection();
const VISIT_SECONDS = 900;
const PHOTO_WIDTHS = [...EVIDENCE_WIDTHS, 1920];
const REFUSAL = 'Esse horário acabou de ser reservado. Escolha outro.';
// Sem placa de vídeo, o Chromium e o Firefox só desenham WebGL se forem autorizados a usar o processador.
const GL = {
    chromium: { args: ['--use-angle=swiftshader', '--enable-unsafe-swiftshader', '--ignore-gpu-blocklist'] },
    firefox: { firefoxUserPrefs: { 'webgl.forbid-software': false, 'webgl.force-enabled': true } },
};
const TYPES = {
    '.html': 'text/html; charset=utf-8',
    '.css': 'text/css',
    '.js': 'text/javascript',
    '.svg': 'image/svg+xml',
    '.png': 'image/png',
    '.webp': 'image/webp',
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

/** A cena desenha enquanto algo se mexe: espera ela carregar e parar, e as animações do texto também. */
async function rest(page) {
    const twoFrames = () => page.evaluate(() => new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve))));
    await twoFrames();
    await page.waitForFunction(() => {
        const { classList } = document.documentElement;

        return !classList.contains('scene') || (classList.contains('ready') && !document.querySelector('.stage').hasAttribute('data-moving'));
    }, null, { timeout: 90_000, polling: 100 });
    await page.evaluate(() => Promise.allSettled(document.getAnimations().map((animation) => animation.finished)));
    await twoFrames();
}

async function scrollTo(page, top) {
    await page.evaluate((top) => window.scrollTo({ top, behavior: 'instant' }), top);
    await page.waitForTimeout(100);
    await rest(page);
}

const toBooking = async (page) => scrollTo(page, await page.locator('.booking').evaluate((section) => section.offsetTop));

/** O vídeo carrega, tem capa, não toca sozinho, e o botão dele toca e para. */
async function inspectVideo(page) {
    const video = page.locator('video');
    const button = page.locator('[data-play]');
    await video.scrollIntoViewIfNeeded();
    await page.waitForFunction(() => document.querySelector('video').readyState >= 1, null, { timeout: 15_000 });
    const problems = await video.evaluate((element) => [
        ...(element.poster ? [] : ['video without a poster']),
        ...(element.paused ? [] : ['video playing by itself']),
        ...(element.controls ? ['two sets of video controls'] : []),
    ]);
    await button.focus();
    await page.keyboard.press('Enter');
    await page.waitForFunction(() => document.querySelector('video').currentTime > 0, null, { timeout: 15_000 });
    await page.waitForFunction(() => document.querySelector('[data-play]').textContent === 'Pausar', null, { timeout: 5_000 })
        .catch(() => problems.push('the video button does not offer to pause'));
    await page.keyboard.press('Enter');
    if (!(await video.evaluate((element) => element.paused))) problems.push('the video button does not pause');
    await page.evaluate(() => document.activeElement.blur());
    await scrollTo(page, 0);

    return problems;
}

/** O que está inteiro na janela e sem transparência. */
const isInView = (page, selector) => page.locator(selector).filter({ visible: true }).first().evaluate((element) => {
    const { top, bottom, left, right } = element.getBoundingClientRect();
    let opacity = 1;
    for (let parent = element; parent; parent = parent.parentElement) opacity *= Number(getComputedStyle(parent).opacity);

    return opacity > 0.99 && top >= -1 && bottom <= innerHeight + 1 && left >= -1 && right <= innerWidth + 1;
}, null, { timeout: 3000 }).catch(() => false);

/** Reserva, recusa e desfecho: a página não rola, cada passo cabe na tela e o segundo cliente fica com outro horário. */
async function book(page, press, look = async () => []) {
    const problems = [];
    const expectInView = async (step, selectors) => {
        for (const selector of selectors) if (!(await isInView(page, selector))) problems.push(`${step}: ${selector} is not whole on the screen`);
    };
    const title = () => page.locator('#book').textContent();
    const taken = (panel) => page.locator(`[data-panel="${panel}"] .times input:disabled`).evaluateAll((inputs) => inputs.map(({ value }) => value));
    await toBooking(page);
    await expectInView('choosing', ['#book', '[data-panel="choosing"] .choices', '[data-panel="choosing"] .times', '[data-panel="choosing"] .reserve']);
    const takenAtFirst = await taken('choosing');
    await press(page.locator('[name="service"][value="60"]'));
    if ((await taken('choosing')).length <= takenAtFirst.length) problems.push('a longer service still fits everywhere');
    await press(page.locator('[name="service"][value="45"]'));
    await press(page.locator('[name="time"][value="11:15"]'));
    const before = await page.evaluate(() => scrollY);
    await press(page.getByRole('button', { name: 'Reservar 11:15', exact: true }));
    await rest(page);
    if ((await title()) !== 'Reservado') problems.push('booking did not answer');
    if (!(await page.locator('[data-panel="booked"] .lead').textContent()).includes('11:15 às 12:00, Corte com Lia Prado')) problems.push('the receipt has the wrong data');
    await expectInView('booked', ['#book', '[data-panel="booked"] .lead', '[data-rival]']);
    problems.push(...(await look('booked')));
    await press(page.getByRole('button', { name: 'Reservar 11:15 como Bruno' }));
    await rest(page);
    if ((await title()) !== 'Ocupado' || (await page.locator('.notice').textContent()).trim() !== REFUSAL) problems.push('the second customer was not refused');
    if (!(await taken('refused')).includes('11:15')) problems.push('the lost time is still free for the second customer');
    await expectInView('refused', ['#book', '.notice', '[data-panel="refused"] .times', '[data-panel="refused"] .reserve']);
    problems.push(...(await look('refused')));
    const other = await page.locator('[name="rivalTime"]:checked').inputValue();
    await press(page.getByRole('button', { name: `Reservar ${other}`, exact: true }));
    await rest(page);
    if (other === '11:15' || (await page.locator('[data-panel="settled"] .lead').textContent()) !== `Você às 11:15, Bruno às ${other}`) problems.push('the second customer did not get another time');
    await expectInView('settled', ['#book', '[data-panel="settled"] .lead', '[data-panel="settled"] [data-again]']);
    problems.push(...(await look('settled')));
    if ((await page.evaluate(() => scrollY)) !== before) problems.push('booking scrolled the page');
    await press(page.locator('[data-panel="settled"] [data-again]'));
    if (!(await isInView(page, '[data-panel="choosing"] .reserve'))) problems.push('starting over does not show the form');

    return problems;
}

/** O mesmo caminho para um par de horários, pelos nomes dos botões. */
async function bookPair(page, time, rivalTime, look) {
    const problems = [];
    const submit = async (name, step) => {
        await page.getByRole('button', { name, exact: true }).click();
        await rest(page);
        problems.push(...(await look(step)));
    };
    await toBooking(page);
    await page.locator(`[name="time"][value="${time}"]`).click();
    await submit(`Reservar ${time}`, 'booked');
    await submit(`Reservar ${time} como Bruno`, 'refused');
    await page.locator(`[name="rivalTime"][value="${rivalTime}"]`).click();
    await submit(`Reservar ${rivalTime}`, 'settled');

    return problems;
}

/** Celulares do mesmo tamanho e agenda ampliada de borda a borda. As fotos são destas paradas e do fim da página. */
async function inspectProduct(page, photograph) {
    const problems = [];
    const topOf = (selector) => page.locator(selector).evaluate((element) => element.getBoundingClientRect().top + scrollY);
    const phones = await page.locator('.phone').evaluateAll((elements) => elements.map((element) => element.offsetWidth));
    if (Math.max(...phones) - Math.min(...phones) > 1) problems.push(`phones of different widths: ${phones.join(', ')}`);
    await scrollTo(page, await topOf('.minutes'));
    await photograph('site-minutes');
    await scrollTo(page, await topOf('.path'));
    await photograph('site-path');
    await scrollTo(page, await topOf('.agenda-stage'));
    await photograph('site-agenda');
    const { left, right, width } = await page.locator('.sheet').evaluate((sheet) => ({ ...sheet.getBoundingClientRect().toJSON(), width: document.documentElement.clientWidth }));
    if (left > 1 || right < width - 1) problems.push(`the agenda goes from ${left} to ${right} of ${width} px`);
    await scrollTo(page, await page.evaluate(() => document.documentElement.scrollHeight));
    await photograph('site-install');

    return problems;
}

/** Quem rola de 0,75 em 0,75 de janela passa pela demonstração inteira, comece de onde começar. */
async function inspectScroll(page) {
    const { top, bottom, height } = await page.locator('.booking').evaluate((section) => ({ top: section.offsetTop, bottom: section.offsetTop + section.offsetHeight, height: innerHeight }));
    const problems = [];
    for (const start of [0, 0.25, 0.5]) {
        let isSeen = false;
        for (let at = start * height; at < bottom && !isSeen; at += height * 0.75) {
            if (at < top - height) continue;
            await scrollTo(page, at);
            isSeen = (await isInView(page, '#book')) && (await isInView(page, '[data-panel="choosing"] .times')) && (await isInView(page, '[data-panel="choosing"] .reserve'));
        }
        if (!isSeen) problems.push(`scrolling from ${start} of a window never shows the whole booking`);
    }

    return problems;
}

/** Contraste de cada texto à vista contra o que está atrás dele, no quadro de agora. */
async function measureContrast(page) {
    const texts = await page.evaluate(() => {
        const found = [];
        const walker = document.createTreeWalker(document.querySelector('main'), NodeFilter.SHOW_TEXT);
        const range = document.createRange();
        const menu = document.querySelector('.bar div').getBoundingClientRect();
        for (let node = walker.nextNode(); node; node = walker.nextNode()) {
            const element = node.parentElement;
            if (!node.textContent.trim() || !element.checkVisibility() || element.closest('.sr-only, [hidden], video')) continue;
            let opacity = 1;
            for (let parent = element; parent; parent = parent.parentElement) opacity *= Number(getComputedStyle(parent).opacity);
            if (opacity < 0.9) continue;
            const { color, fontSize } = getComputedStyle(element);
            range.selectNodeContents(node);
            for (const { x, y, width, height } of range.getClientRects()) {
                const isUncovered = [[0.1, 0.5], [0.5, 0.5], [0.9, 0.5]].every(([dx, dy]) => (element.closest('.chip') ?? element).contains(document.elementFromPoint(x + width * dx, y + height * dy)));
                // O menu fixo passa por cima do texto que rola: a parte coberta não conta.
                const isUnderMenu = !element.closest('.bar') && x < menu.right && x + width > menu.left && y < menu.bottom && y + height > menu.top;
                if (!isUnderMenu && x >= 0 && y >= 0 && x + width <= innerWidth && y + height <= innerHeight && isUncovered) found.push({ text: node.textContent.trim().slice(0, 40), color, size: parseFloat(fontSize), x, y, width, height });
            }
        }
        document.documentElement.classList.add('measuring');

        return found;
    });
    const image = (await page.screenshot({ timeout: 90_000 })).toString('base64');

    return page.evaluate(async ({ texts, image }) => {
        document.documentElement.classList.remove('measuring');
        const picture = new Image();
        picture.src = `data:image/png;base64,${image}`;
        await picture.decode();
        const context = Object.assign(document.createElement('canvas'), { width: picture.width, height: picture.height }).getContext('2d');
        context.drawImage(picture, 0, 0);
        const zoom = picture.width / innerWidth;
        const luminance = (rgb) => rgb.map((value) => value / 255).map((value) => (value <= 0.04045 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4)).reduce((sum, value, index) => sum + value * [0.2126, 0.7152, 0.0722][index], 0);

        return texts.flatMap(({ text, color, size, x, y, width, height }) => {
            const own = luminance(color.match(/[\d.]+/g).slice(0, 3).map(Number));
            const { data } = context.getImageData(x * zoom, y * zoom, Math.max(width * zoom, 1), Math.max(height * zoom, 1));
            const ratios = [];
            for (let index = 0; index < data.length; index += 28) {
                const behind = luminance([data[index], data[index + 1], data[index + 2]]);
                ratios.push((Math.max(own, behind) + 0.05) / (Math.min(own, behind) + 0.05));
            }
            const worst = ratios.sort((one, other) => one - other)[Math.floor(ratios.length * 0.04)];

            return worst < (size >= 24 ? 3 : 4.5) ? [`contrast ${worst.toFixed(2)} on "${text}"`] : [];
        });
    }, { texts, image });
}

/** O contraste no meio do movimento, de meia em meia janela, e em cada passo da reserva. */
async function inspectContrast(page, photograph) {
    const problems = new Set();
    await page.addStyleTag({ content: '.measuring main * { -webkit-text-fill-color: transparent !important; text-decoration-color: transparent !important; }' });
    const { total, step } = await page.evaluate(() => ({ total: document.documentElement.scrollHeight - innerHeight, step: innerHeight * 0.5 }));
    for (let top = 0; top <= total + step; top += step) {
        await page.evaluate((top) => window.scrollTo({ top, behavior: 'instant' }), top);
        await page.waitForTimeout(250);
        for (const problem of await measureContrast(page)) problems.add(`${problem} at ${Math.round(top)} px`);
    }

    const look = async (stage) => (await measureContrast(page)).map((problem) => `${stage}: ${problem}`);
    const booked = await book(page, (locator) => locator.click(), look);
    // O par mais distante é o que mais abre o quadro.
    const apart = await bookPair(page, '09:45', '17:00', look);
    await photograph('site-settled-apart');

    return [...problems, ...booked, ...apart.map((problem) => `09:45 and 17:00: ${problem}`)];
}

/** Parada ou coberta, a cena não desenha; e nunca passa de 1,5 ponto por pixel. */
async function inspectScene(page) {
    const problems = [];
    const draws = async (work) => {
        await page.evaluate(() => { globalThis.draws = 0; });
        await work();

        return page.evaluate(() => globalThis.draws);
    };
    if (!(await page.evaluate(() => document.documentElement.classList.contains('ready')))) return ['the scene did not load'];
    const ratio = await page.evaluate(() => document.querySelector('.stage').width / innerWidth);
    if (ratio > 1.5) problems.push(`the scene draws ${ratio} dots per pixel`);
    const atRest = await draws(() => page.waitForTimeout(1500));
    if (atRest) problems.push(`${atRest} draws with everything at rest`);
    const cover = await page.locator('.path').evaluate((section) => section.offsetTop + innerHeight * 0.5);
    await scrollTo(page, cover);
    const underCover = await draws(async () => {
        await scrollTo(page, cover + 60);
        await page.waitForTimeout(500);
    });
    if (underCover) problems.push(`${underCover} draws behind an opaque section`);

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
    const total = await page.locator('a[href], button, pre, input:checked').filter({ visible: true }).count();
    const reached = new Set();
    const problems = [];
    for (let press = 0; press < total + 10 && reached.size < total; press++) {
        await page.keyboard.press(engine === 'webkit' ? 'Alt+Tab' : 'Tab');
        const focused = await page.evaluate(() => {
            const element = document.activeElement;
            // O campo da ficha é invisível: quem mostra o foco é o desenho ao lado dele.
            const style = getComputedStyle(element.matches('.chip input') ? element.nextElementSibling : element);

            return {
                index: [...document.querySelectorAll('a[href], button, pre, input:checked')].filter((control) => control.checkVisibility()).indexOf(element),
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
async function visit(browser, label, { script, ...options }, work) {
    // Um navegador travado não responde nem a fechar: sem prazo, a execução ficaria parada para sempre.
    const startedAt = Date.now();
    const giveUp = setTimeout(() => {
        console.error([...failures, `${label}: stuck for ${VISIT_SECONDS} s`].join('\n'));
        process.exit(1);
    }, VISIT_SECONDS * 1000);
    const context = await browser.newContext({ locale: 'pt-BR', ...options });
    if (script) await context.addInitScript(script);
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
        if (options.javaScriptEnabled !== false) {
            await page.evaluate(() => document.fonts.ready);
            // As telas do produto só carregam perto da janela: aqui, todas de uma vez, para achar imagem quebrada.
            await page.evaluate(() => Promise.allSettled([...document.images].map((image) => {
                image.loading = 'eager';

                return image.decode();
            })));
            await rest(page);
        }
        for (const problem of await work(page)) failures.add(`${label}: ${problem}`);
        loads++;
    } catch (error) {
        failures.add(`${label}: ${error.message.split('\n')[0]}`);
    }
    await context.close();
    clearTimeout(giveUp);
    console.log(`${label}: ${Math.round((Date.now() - startedAt) / 1000)} s`);
}

const WITHOUT_WEBGL = 'const { getContext } = HTMLCanvasElement.prototype; HTMLCanvasElement.prototype.getContext = function (kind, ...options) { return /webgl/.test(kind) ? null : getContext.call(this, kind, ...options); };';
const NOTE_MOTION = "globalThis.moved = []; for (const name of ['transitionrun', 'animationstart']) document.addEventListener(name, ({ target, propertyName, animationName }) => moved.push(`${target.localName}.${target.className} ${propertyName ?? animationName}`), true); const { animate } = Element.prototype; Element.prototype.animate = function (...options) { moved.push(this.localName); return animate.apply(this, options); };";
const COUNT_DRAWS = "globalThis.draws = 0; for (const name of ['drawElements', 'drawArrays', 'drawElementsInstanced']) { const draw = WebGL2RenderingContext.prototype[name]; WebGL2RenderingContext.prototype[name] = function (...options) { globalThis.draws++; return draw.apply(this, options); }; }";

mkdirSync(evidence, { recursive: true });
try {
    for (const engine of engines) {
        const browser = await launch(engine, GL[engine]);
        const minimumTarget = (width) => (width < 1024 ? 44 : 24);
        for (const width of widths) {
            const viewport = { width, height: width < 768 ? 812 : 900 };
            const photograph = (page, name) => engine === 'chromium' && PHOTO_WIDTHS.includes(width)
                && page.screenshot({ path: join(evidence, `${name}-${width}.jpg`), type: 'jpeg', quality: 82, timeout: 90_000 });
            for (const [colorScheme, reducedMotion] of [['dark', 'no-preference'], ['light', 'reduce']]) {
                const label = `${engine} ${width} ${colorScheme} ${reducedMotion}`;
                const isMoving = reducedMotion !== 'reduce';
                const check = async (page) => {
                    const found = [...(await audit(page, label)), ...(await inspect(page, minimumTarget(width)))];
                    const moved = await page.evaluate(() => globalThis.moved ?? []);

                    return moved.length ? [...found, `animation with reduced motion: ${moved.join(', ')}`] : found;
                };
                await visit(browser, label, { viewport, colorScheme, reducedMotion, hasTouch: width < 768, script: !isMoving && NOTE_MOTION }, async (page) => {
                    if (isMoving) await photograph(page, 'site');
                    const problems = [...(await check(page)), ...(await inspectVideo(page))];
                    const press = (locator) => (width < 768 ? locator.tap() : locator.click());

                    return [...problems, ...(await book(page, press, async (step) => {
                        if (isMoving) await photograph(page, `site-${step}`);

                        return (await check(page)).map((problem) => `${step}: ${problem}`);
                    })), ...(await inspectScroll(page)), ...(await inspectProduct(page, async (name) => {
                        // Com movimento reduzido só a fila de celulares muda de desenho.
                        if (isMoving) await photograph(page, name);
                        else if (name === 'site-path') await photograph(page, `${name}-reduced`);
                    }))];
                });
            }
            await visit(browser, `${engine} ${width} keyboard`, { viewport, reducedMotion: 'reduce' }, async (page) => [
                ...(await inspectKeyboard(page, engine)),
                ...(await inspectLinks(page, address)),
                ...(await book(page, async (locator) => {
                    await locator.focus();
                    await page.keyboard.press('Space');
                })),
            ]);
            await visit(browser, `${engine} ${width} without WebGL`, { viewport, script: WITHOUT_WEBGL }, async (page) => {
                const problems = await inspect(page, minimumTarget(width));
                // A foto mostra 09:45 e 11:15: com outra escolha ela sai, para não contradizer o texto.
                const expectPicture = async (step, isExpected) => {
                    const picture = await page.locator('.booking-view').evaluate((element) => {
                        const { display, backgroundImage } = getComputedStyle(element, '::before');

                        return display === 'none' ? '' : backgroundImage;
                    });

                    return picture.includes(`scene-${step}.webp`) === isExpected ? [] : [`${step}: ${isExpected ? 'no picture of the pegs' : 'the picture shows another booking'}`];
                };
                if (!(await page.locator('.still img').isVisible())) problems.push('no picture in place of the scene');
                problems.push(...(await expectPicture('choosing', true)), ...(await book(page, (locator) => locator.click(), async (step) => {
                    await photograph(page, `site-no-webgl-${step}`);

                    return expectPicture(step, false);
                })));

                return [...problems, ...(await bookPair(page, '09:45', '11:15', (step) => expectPicture(step, true)))];
            });
            await visit(browser, `${engine} ${width} without JavaScript`, { viewport, javaScriptEnabled: false }, async (page) => {
                const problems = await inspect(page, minimumTarget(width));
                for (const selector of ['h1', '#minutes', '#book', '.no-js-only', '.strip li:last-child img', 'video[controls]', '.sheet img', '.agenda li:last-child', 'pre']) {
                    if (!(await page.locator(selector).isVisible())) problems.push(`hidden without JavaScript: ${selector}`);
                }

                return problems;
            });
            if (engine === 'chromium') await visit(browser, `${engine} ${width} contrast in motion`, { viewport }, (page) => inspectContrast(page, (name) => photograph(page, name)));
        }
        await visit(browser, `${engine} scene`, { viewport: { width: 1024, height: 700 }, deviceScaleFactor: 3, script: COUNT_DRAWS }, inspectScene);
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
