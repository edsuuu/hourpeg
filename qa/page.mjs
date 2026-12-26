// A reserva da página em site/ de ponta a ponta: mouse, toque, teclado, sem WebGL e a dança dos tamanhos.
// node qa/page.mjs [mouse touch keyboard no-webgl stills]. As fotos vão para shots/.
import assert from 'node:assert/strict';
import { createReadStream, existsSync, mkdirSync } from 'node:fs';
import { createServer } from 'node:http';
import { extname, join, normalize } from 'node:path';
import { chromium } from 'playwright-core';

const folder = join(import.meta.dirname, '../site');
const out = join(import.meta.dirname, '../shots');
const TYPES = { '.html': 'text/html; charset=utf-8', '.css': 'text/css', '.js': 'text/javascript', '.svg': 'image/svg+xml', '.png': 'image/png', '.webp': 'image/webp', '.jpg': 'image/jpeg', '.webm': 'video/webm', '.mp4': 'video/mp4', '.woff2': 'font/woff2' };
mkdirSync(out, { recursive: true });
const server = createServer((request, response) => {
    const path = new URL(request.url, 'http://localhost').pathname;
    const file = join(folder, normalize(path.endsWith('/') ? `${path}index.html` : path));
    if (!file.startsWith(folder) || !existsSync(file)) return response.writeHead(404).end();
    response.writeHead(200, { 'Content-Type': TYPES[extname(file)] ?? 'application/octet-stream' });
    createReadStream(file).pipe(response);
}).listen(4801, '127.0.0.1');

const REFUSED = 'Esse horário acabou de ser reservado. Escolha outro.';
const PHONE = { viewport: { width: 375, height: 812 }, hasTouch: true, isMobile: true };
const DESKTOP = { viewport: { width: 1440, height: 900 } };
const CASES = {
    async mouse(open) {
        const page = await open(DESKTOP);
        await toBooking(page);
        await shoot(page, 'mouse-1-choosing');
        await page.mouse.move(900, 380, { steps: 4 });
        await still(page);
        await shoot(page, 'mouse-2-preview');
        await page.mouse.click(900, 380);
        await still(page);
        assert.match(await page.locator('[data-stage="booked"] h3').innerText(), /^\d\d:\d\d é seu$/, 'a click on the board books');
        await shoot(page, 'mouse-3-booked');
        await page.locator('[data-rival]').click();
        await still(page);
        assert.equal(await page.locator('[data-stage="refused"] h3').innerText(), REFUSED);
        await shoot(page, 'mouse-4-refused');
    },
    async touch(open) {
        const page = await open(PHONE);
        await toBooking(page);
        await shoot(page, 'touch-1-choosing');
        await page.locator('.chip', { hasText: 'Caio Nunes' }).tap();
        await page.locator('.chip', { hasText: 'Barba' }).tap();
        await page.getByRole('button', { name: /^Reservar/ }).tap();
        await still(page);
        await shoot(page, 'touch-2-booked');
        await page.locator('[data-rival]').tap();
        await still(page);
        assert.equal(await page.locator('[data-stage="refused"] h3').innerText(), REFUSED);
        await shoot(page, 'touch-3-refused');
        await page.locator('[data-stage="refused"] [data-again]').tap();
        assert.ok(await page.locator('.times').isVisible(), 'starting over shows the hours again');
        const small = await page.locator('a:visible, button:visible, .chip:visible').evaluateAll((items) => items.map((item) => [item.textContent.trim(), item.getBoundingClientRect()]).filter(([, { width, height }]) => height < 43.5 || width < 43.5).map(([text, { width, height }]) => `${text} ${width}x${height}`));
        console.log('touch targets under 44 px:', small.join(' | ') || 'none');
    },
    async keyboard(open) {
        const page = await open(DESKTOP);
        await toBooking(page);
        await page.locator('.times input:checked').focus();
        await page.keyboard.press('ArrowRight');
        const time = await page.locator('.times input:checked').inputValue();
        assert.notEqual(time, '09:45', 'the arrow changes the hour');
        assert.equal(await page.evaluate(() => document.activeElement.value), time, 'focus stays on the hours');
        await page.keyboard.press('Enter');
        assert.equal(await page.locator('[data-stage="booked"] h3').innerText(), `${time} é seu`);
        await page.keyboard.press('Tab');
        await still(page);
        await shoot(page, 'keyboard-1-rival');
        await page.keyboard.press('Enter');
        assert.equal(await page.locator('[data-stage="refused"] h3').innerText(), REFUSED);
    },
    async 'no-webgl'(open) {
        for (const [name, size] of [['desktop', DESKTOP], ['phone', PHONE]]) {
            const page = await open(size, ['--disable-3d-apis']);
            assert.equal(await page.evaluate(() => document.documentElement.classList.contains('scene')), false);
            await shoot(page, `no-webgl-${name}-1`);
            await page.locator('#book').scrollIntoViewIfNeeded();
            await page.getByRole('button', { name: /^Reservar/ }).click();
            await page.locator('[data-rival]').click();
            assert.equal(await page.locator('[data-stage="refused"] h3').innerText(), REFUSED);
            await shoot(page, `no-webgl-${name}-2`);
        }
    },
    // A entrada e a batida, quadro a quadro, com o relógio parado na mão.
    async motion(open) {
        const page = await open(DESKTOP, undefined, true);
        for (let frame = 1; frame <= 7; frame++) {
            for (let step = 0; step < 4; step++) await page.clock.fastForward(80);
            await shoot(page, `motion-in-${frame}`);
        }
        await page.evaluate(() => scrollTo({ top: document.querySelector('.booking').offsetTop, behavior: 'instant' }));
        for (let step = 0; step < 12; step++) await page.clock.fastForward(300);
        await page.evaluate(() => document.querySelector('.console form').requestSubmit());
        for (let step = 0; step < 6; step++) await page.clock.fastForward(300);
        await page.evaluate(() => document.querySelector('[data-rival]').click());
        for (let frame = 1; frame <= 6; frame++) {
            for (let step = 0; step < 4; step++) await page.clock.fastForward(50);
            await shoot(page, `motion-hit-${frame}`);
        }
    },
    // Cada seção parada, em quatro telas.
    async tour(open) {
        for (const [name, options] of [['desktop', DESKTOP], ['phone', PHONE], ['wide', { viewport: { width: 1920, height: 1080 } }], ['tablet', { viewport: { width: 768, height: 1024 } }]]) {
            const page = await open(options);
            const stops = await page.evaluate(() => [...document.querySelectorAll('main > section')].flatMap((section) => {
                const extra = section.offsetHeight - innerHeight;

                return extra > innerHeight * 0.25 ? [section.offsetTop, section.offsetTop + extra] : [section.offsetTop];
            }));
            for (const [index, top] of [...stops, 1e6].entries()) {
                await page.evaluate((top) => scrollTo({ top, behavior: 'instant' }), top);
                await still(page);
                await shoot(page, `tour-${name}-${String(index).padStart(2, '0')}`);
            }
            const overflow = await page.evaluate(() => document.documentElement.scrollWidth - innerWidth);
            assert.ok(overflow <= 0, `${name} scrolls sideways by ${overflow}px`);
        }
    },
    // As imagens paradas de site/assets (scene-*.webp) saem daqui, sem o texto por cima.
    async stills(open) {
        for (const [name, viewport] of [['desktop', { width: 1920, height: 1080 }], ['phone', { width: 750, height: 1624 }]]) {
            const page = await open({ viewport });
            await page.addStyleTag({ content: 'main { visibility: hidden; }' });
            await still(page);
            await page.screenshot({ path: join(out, `scene-${name}.png`), timeout: 120000 });
            if (name === 'phone') continue;
            const { offsetTop, offsetHeight } = await page.evaluate(() => { const { offsetTop, offsetHeight } = document.querySelector('.minutes'); return { offsetTop, offsetHeight }; });
            await page.evaluate((top) => scrollTo({ top, behavior: 'instant' }), offsetTop + offsetHeight - viewport.height);
            await still(page);
            await page.screenshot({ path: join(out, 'scene-minutes.png'), timeout: 120000 });
            await toBooking(page);
            await page.evaluate(() => { document.querySelector('.console form').requestSubmit(); document.querySelector('[data-rival]').click(); });
            await still(page);
            await page.screenshot({ path: join(out, 'scene-refused.png'), timeout: 120000 });
        }
    },
};

async function toBooking(page) {
    await page.evaluate(() => scrollTo({ top: document.querySelector('.booking').offsetTop, behavior: 'instant' }));
    await still(page);
}

// Espera a cena parar: a máquina do GitHub desenha sem placa de vídeo.
async function still(page) {
    await page.waitForTimeout(500);
    await page.waitForFunction(() => !document.documentElement.classList.contains('scene') || document.documentElement.classList.contains('ready') && !document.querySelector('.stage').hasAttribute('data-moving'), null, { timeout: 90000, polling: 300 });
    await page.waitForTimeout(500);
}

const shoot = (page, name) => page.screenshot({ path: join(out, `${name}.jpg`), type: 'jpeg', quality: 88, timeout: 90000 });

let failures = 0;
for (const name of process.argv.length > 2 ? process.argv.slice(2) : Object.keys(CASES)) {
    const browsers = [];
    const open = async (options, args = ['--use-angle=swiftshader', '--enable-unsafe-swiftshader', '--ignore-gpu-blocklist'], isFrozen = false) => {
        const browser = await chromium.launch({ args });
        browsers.push(browser);
        const page = await (await browser.newContext({ locale: 'pt-BR', ...options })).newPage();
        page.on('console', (message) => message.type() === 'error' && console.log(`${name} console: ${message.text()}`));
        page.on('pageerror', (error) => { failures++; console.log(`${name} script: ${error.message}`); });
        if (isFrozen) {
            await page.clock.install({ time: new Date('2026-12-28T09:00:00') });
            await page.clock.pauseAt(new Date('2026-12-28T09:00:01'));
        }
        await page.goto('http://127.0.0.1:4801/');
        if (isFrozen) {
            while (!await page.evaluate(() => document.documentElement.classList.contains('ready'))) {
                await page.waitForTimeout(100);
                await page.clock.runFor(20);
            }

            return page;
        }
        await still(page);

        return page;
    };
    await CASES[name](open).then(() => console.log(`ok ${name}`), (error) => { failures++; console.log(`FAILED ${name}: ${error.message}`); });
    for (const browser of browsers) await browser.close();
}
server.close();
process.exitCode = failures ? 1 : 0;
