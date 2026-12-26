import { execFileSync } from 'node:child_process';
import { copyFileSync, mkdirSync, mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';
import { signIn } from './panel.mjs';
import { chooseDay } from './public.mjs';
import { openContext, root, withProduct } from './server.mjs';

/*
 * Grava site/assets com o produto rodando: o celular do segundo cliente, que perde o horário, as cinco telas de quem
 * reserva e a agenda do dia. As imagens paradas da cena (scene-*.webp) não saem daqui. Só o WebKit escreve a data do campo no idioma da página. O roteiro não rola a tela por conta própria:
 * cada foto é o que a pessoa vê ao chegar ali.
 */
const assets = join(root, 'site/assets');
const TIME = '08:00';
const PROFESSIONAL = 'Lia Prado';
const PHONE = { viewport: { width: 360, height: 640 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true, reducedMotion: 'reduce', colorScheme: 'dark' };
const NAME = 'second-customer';

const webp = (from, name) => execFileSync('ffmpeg', ['-y', '-loglevel', 'error', '-i', from, '-c:v', 'libwebp', '-quality', '82', join(assets, `${name}.webp`)], { stdio: 'inherit' });

async function openTimes(page, tools, look = async () => {}) {
    await page.goto(tools.url('studio', '/c/agendar'));
    await look('service');
    await page.getByRole('button', { name: /^Corte/ }).click();
    await page.getByRole('button', { name: PROFESSIONAL }).waitFor();
    await look('professional');
    await page.getByRole('button', { name: PROFESSIONAL }).click();
    await page.getByRole('heading', { name: 'Que dia?' }).waitFor();
    await look('day');
    await chooseDay(page, tools.scenario);
    await page.getByRole('button', { name: TIME, exact: true }).waitFor();
    await look('time');
}

async function fill(page, name, phone, email) {
    await page.getByRole('heading', { name: 'Seus dados', exact: true }).waitFor();
    await page.getByLabel('Nome').fill(name);
    await page.getByLabel('Telefone').fill(phone);
    await page.getByLabel('E-mail').fill(email);
}

const confirm = (page) => page.getByRole('button', { name: /^Confirmar às/ });

async function record({ browser, ...tools }, folder) {
    const opened = [];
    const open = async (options) => {
        const { context, problems } = await openContext(browser, options);
        opened.push({ context, problems });
        const page = await context.newPage();
        page.setDefaultTimeout(15_000);

        return page;
    };
    const frames = [];
    const second = await open(PHONE);
    const shoot = async (seconds) => {
        await second.evaluate(() => document.fonts.ready);
        const frame = `${String(frames.length).padStart(2, '0')}.png`;
        await second.screenshot({ path: join(folder, frame) });
        frames.push({ frame, seconds });
    };
    /** Marca onde o dedo toca, fotografa e toca. */
    const tap = async (locator) => {
        await locator.scrollIntoViewIfNeeded();
        await locator.evaluate((element) => {
            const { x, y, width, height } = element.getBoundingClientRect();
            const ring = document.createElement('div');
            ring.id = 'tap';
            ring.style.cssText = `position: fixed; left: ${x + width / 2 - 28}px; top: ${y + height / 2 - 28}px; width: 56px; height: 56px;
                border: 3px solid #8DBDFB; border-radius: 50%; background: rgb(141 189 251 / 0.35); z-index: 99; pointer-events: none;`;
            document.body.append(ring);
        });
        await shoot(0.7);
        await second.evaluate(() => document.getElementById('tap').remove());
        await locator.click();
    };

    await openTimes(second, tools);
    await shoot(1.5);

    // Enquanto isso, a primeira cliente fica com o horário.
    const first = await open({ ...PHONE, viewport: { width: 375, height: 812 }, colorScheme: 'light' });
    const look = async (step) => {
        await first.evaluate(() => {
            document.activeElement?.blur();

            return document.fonts.ready;
        });
        const path = join(folder, `client-${step}.png`);
        await first.screenshot({ path, fullPage: true });
        webp(path, `client-${step}`);
    };
    await openTimes(first, tools, look);
    await first.getByRole('button', { name: TIME, exact: true }).click();
    await fill(first, 'Marina Costa', '(11) 90000-0003', 'marina@example.com');
    await confirm(first).click();
    await first.getByRole('heading', { name: 'Horário reservado' }).waitFor();
    await look('booked');

    await tap(second.getByRole('button', { name: TIME, exact: true }));
    await second.getByRole('heading', { name: 'Seus dados', exact: true }).waitFor();
    await shoot(1);
    await fill(second, 'Bruno Reis', '(11) 90000-0004', 'bruno.reis@example.com');
    await shoot(1);
    await tap(confirm(second));
    await second.getByText('acabou de ser reservado').first().waitFor();
    await shoot(4);
    // A capa é o fim da história: o aviso na tela de quem perdeu o horário.
    copyFileSync(join(folder, frames.at(-1).frame), join(assets, `${NAME}.png`));

    // agenda-light.png é a do README; as outras duas são da página.
    for (const [name, viewport] of [['agenda-light', { width: 1024, height: 756 }], ['agenda', { width: 1440, height: 1000 }], ['agenda-phone', { width: 375, height: 667 }]]) {
        const agenda = await open({ viewport, deviceScaleFactor: 2, reducedMotion: 'reduce', colorScheme: 'light' });
        await signIn(agenda, tools.url, 'studio');
        await agenda.goto(tools.url('studio', `/agenda?dia=${tools.scenario.date}`));
        await agenda.getByRole('link', { name: /Marina Costa/ }).waitFor();
        await agenda.evaluate(() => document.fonts.ready);
        const path = join(name === 'agenda-light' ? assets : folder, `${name}.png`);
        await agenda.screenshot({ path });
        if (name !== 'agenda-light') webp(path, name);
    }

    const found = opened.flatMap(({ problems }) => problems);
    if (found.length) throw new Error(found.join('\n'));

    return frames;
}

function encode(frames, folder) {
    // O concat só respeita a duração do último quadro se ele aparecer de novo.
    const list = [...frames.flatMap(({ frame, seconds }) => [`file '${frame}'`, `duration ${seconds}`]), `file '${frames.at(-1).frame}'`];
    writeFileSync(join(folder, 'list.txt'), list.join('\n'));
    for (const [extension, codec] of [
        ['mp4', ['-c:v', 'libx264', '-crf', '24', '-preset', 'slow', '-movflags', '+faststart']],
        ['webm', ['-c:v', 'libvpx-vp9', '-crf', '34', '-b:v', '0']],
    ]) {
        execFileSync('ffmpeg', [
            '-y', '-loglevel', 'error', '-f', 'concat', '-safe', '0', '-i', join(folder, 'list.txt'),
            '-vf', 'fps=10,format=yuv420p', '-an', ...codec, join(assets, `${NAME}.${extension}`),
        ], { stdio: 'inherit' });
    }
}

mkdirSync(join(root, 'storage/framework/testing'), { recursive: true });
const folder = mkdtempSync(join(root, 'storage/framework/testing/recording-'));
try {
    await withProduct('webkit', async (tools) => encode(await record(tools, folder), folder));
} finally {
    rmSync(folder, { recursive: true, force: true });
}
console.log('Screenshots, poster and video written to site/assets.');
