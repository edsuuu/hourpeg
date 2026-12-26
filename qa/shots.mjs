// Fotos da página em site/, só para olhar o desenho: node qa/shots.mjs desktop phone (sem nome, valem todas).
import { createReadStream, existsSync, mkdirSync, rmSync } from 'node:fs';
import { createServer } from 'node:http';
import { extname, join, normalize } from 'node:path';
import { chromium } from 'playwright-core';

const folder = join(import.meta.dirname, '../site');
const out = join(import.meta.dirname, '../shots');
const TYPES = { '.html': 'text/html; charset=utf-8', '.css': 'text/css', '.js': 'text/javascript', '.mjs': 'text/javascript', '.svg': 'image/svg+xml', '.png': 'image/png', '.webp': 'image/webp', '.jpg': 'image/jpeg', '.webm': 'video/webm', '.mp4': 'video/mp4', '.woff2': 'font/woff2', '.glb': 'model/gltf-binary' };
rmSync(out, { recursive: true, force: true });
mkdirSync(out, { recursive: true });
const server = createServer((request, response) => {
    const path = decodeURIComponent(new URL(request.url, 'http://localhost').pathname);
    const file = join(folder, normalize(path.endsWith('/') ? `${path}index.html` : path));
    if (!file.startsWith(folder) || !existsSync(file)) return response.writeHead(404).end();
    response.writeHead(200, { 'Content-Type': TYPES[extname(file)] ?? 'application/octet-stream' });
    createReadStream(file).pipe(response);
}).listen(4800, '127.0.0.1');
const browser = await chromium.launch({ args: ['--use-angle=swiftshader', '--enable-unsafe-swiftshader', '--ignore-gpu-blocklist'] });
const CASES = [
    { name: 'desktop', width: 1440, height: 900 },
    { name: 'wide', width: 1920, height: 1080 },
    { name: 'tablet', width: 768, height: 1024 },
    { name: 'phone', width: 375, height: 812 },
    { name: 'narrow', width: 320, height: 640 },
    { name: 'desktop-reduced', width: 1440, height: 900, reducedMotion: 'reduce' },
    { name: 'phone-reduced', width: 375, height: 812, reducedMotion: 'reduce' },
    { name: 'desktop-no-js', width: 1440, height: 900, javaScriptEnabled: false },
];
for (const { name, width, height, ...options } of CASES.filter(({ name }) => process.argv.length < 3 || process.argv.includes(name))) {
    const context = await browser.newContext({ viewport: { width, height }, locale: 'pt-BR', ...options });
    const page = await context.newPage();
    page.on('console', (message) => ['error', 'warning'].includes(message.type()) && console.log(`${name} console ${message.type()}: ${message.text()}`));
    page.on('pageerror', (error) => console.log(`${name} script: ${error.message}`));
    page.on('response', (response) => response.status() >= 400 && console.log(`${name} ${response.status()} ${response.url()}`));
    page.on('request', (request) => /^http/.test(request.url()) && !request.url().includes('127.0.0.1') && console.log(`${name} OUTSIDE ${request.url()}`));
    await page.goto('http://127.0.0.1:4800/');
    // A entrada em três instantes, para ver o movimento da primeira dobra.
    for (const wait of name === 'desktop' ? [300, 900, 2300] : [3000]) {
        await page.waitForTimeout(wait);
        await page.screenshot({ path: join(out, `${name}-00-${String(wait).padStart(4, '0')}.jpg`), type: 'jpeg', quality: 80 });
    }
    // Rola com a roda, como a pessoa, e fotografa a cada 0,75 de janela.
    await page.mouse.move(width / 2, height / 2);
    for (let shot = 1; shot <= 45; shot++) {
        const before = await page.evaluate(() => scrollY);
        for (let step = 0; step < 6; step++) {
            await page.mouse.wheel(0, height / 8);
            await page.waitForTimeout(60);
        }
        await page.waitForTimeout(500);
        if (options.javaScriptEnabled !== false) {
            await page.waitForFunction(() => !document.querySelector('.stage').hasAttribute('data-moving'), null, { timeout: 60000, polling: 200 });
            await page.evaluate(() => new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve))));
        }
        if ((await page.evaluate(() => scrollY)) === before) break;
        await page.screenshot({ path: join(out, `${name}-${String(shot).padStart(2, '0')}.jpg`), type: 'jpeg', quality: 80 });
    }
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth - innerWidth).catch(() => 0);
    if (overflow > 0) console.log(`${name} OVERFLOW ${overflow}px`);
    await context.close();
}
await browser.close();
server.close();
console.log('done');
