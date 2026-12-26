import { execFileSync, spawn } from 'node:child_process';
import { closeSync, existsSync, mkdirSync, mkdtempSync, openSync, rmSync } from 'node:fs';
import { createServer } from 'node:net';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { chromium, firefox, webkit } from 'playwright-core';

export const root = join(dirname(fileURLToPath(import.meta.url)), '..');

const ENGINES = { chromium, firefox, webkit };
const WIDTHS = [320, 375, 768, 1024, 1440, 1920];

/** As larguras em que as fotos de docs/evidencias são guardadas. */
export const EVIDENCE_WIDTHS = [375, 768, 1440];

/**
 * Lê os parâmetros, em qualquer ordem: grupo de telas, navegador e largura. Sem um deles, valem todos. O que
 * não existe para a execução: uma letra trocada passaria como verde sem conferir nada.
 */
export function selection(groups = []) {
    const accepted = { groups, engines: Object.keys(ENGINES), widths: WIDTHS.map(String) };
    const chosen = { groups: [], engines: [], widths: [] };
    for (const argument of process.argv.slice(2)) {
        const kind = Object.keys(accepted).find((name) => accepted[name].includes(argument));
        if (!kind) {
            console.error(`Unknown parameter: ${argument}. Accepted: ${Object.values(accepted).flat().join(', ')}.`);
            process.exit(1);
        }
        chosen[kind].push(argument);
    }
    for (const kind of Object.keys(accepted)) if (!chosen[kind].length) chosen[kind] = accepted[kind];

    return { ...chosen, widths: chosen.widths.map(Number) };
}

let home;
// Interrompido, ainda passa pelo 'exit', que encerra o servidor e apaga o temporário.
for (const signal of ['SIGINT', 'SIGTERM']) process.once(signal, () => process.exit(1));

/** No macOS o Firefox só abre se puder criar a pasta de perfil: os navegadores ganham uma pasta pessoal só desta execução. */
export function launch(engine, options = {}) {
    if (!home) {
        mkdirSync(join(root, 'storage/framework/testing'), { recursive: true });
        home = mkdtempSync(join(root, 'storage/framework/testing/home-'));
        // Criadas antes: as que o macOS cria sozinho vêm com permissão que proíbe apagar.
        for (const directory of ['Library/Application Support', 'Documents', 'Downloads']) mkdirSync(join(home, directory), { recursive: true });
        process.once('exit', () => {
            try {
                rmSync(home, { recursive: true, force: true, maxRetries: 5 });
            } catch {
                // Um navegador travado ainda escreve na pasta, que fica ignorada pelo Git.
            }
        });
    }

    return ENGINES[engine].launch({ ...options, env: { ...process.env, CFFIXED_USER_HOME: home } });
}

function isFree(port) {
    return new Promise((resolve) => {
        const probe = createServer()
            .once('error', () => resolve(false))
            .once('listening', () => probe.close(() => resolve(true)))
            .listen(port, '127.0.0.1');
    });
}

export async function freePort() {
    for (let port = 4720; port <= 4729; port++) {
        if (await isFree(port)) return port;
    }
    throw new Error('No free port between 4720 and 4729.');
}

/**
 * Sobe o produto com banco próprio e um navegador sem janela, roda `work` e encerra os dois
 * pelo PID, também quando algo falha.
 */
export async function withProduct(engine, work) {
    if (!existsSync(join(root, 'public/build/manifest.json'))) {
        throw new Error('public/build is missing. Run "npm run build" first.');
    }

    const port = await freePort();
    const database = join(root, `storage/framework/testing/qa-${process.pid}.sqlite`);
    const env = {
        ...process.env,
        APP_ENV: 'testing',
        APP_URL: `http://localhost:${port}`,
        CACHE_STORE: 'database',
        SESSION_DRIVER: 'database',
        DB_CONNECTION: 'sqlite',
        DB_DATABASE: database,
        PHP_CLI_SERVER_WORKERS: '4',
        BOOKING_RATE_LIMIT: '100',
    };
    let server;
    let browser;

    const stop = () => {
        if (server) {
            try {
                process.kill(-server.pid, 'SIGTERM');
            } catch {}
            server = undefined;
        }
        for (const suffix of ['', '-wal', '-shm']) rmSync(database + suffix, { force: true });
    };
    process.once('exit', stop);

    try {
        closeSync(openSync(database, 'w'));
        execFileSync('php', ['artisan', 'migrate', '--force', '--quiet'], { cwd: root, env, stdio: 'inherit' });
        const scenario = JSON.parse(execFileSync('php', ['qa/scenario.php'], { cwd: root, env, maxBuffer: 1 << 26 }));

        server = spawn('php', ['-S', `127.0.0.1:${port}`, join(root, 'vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')], {
            cwd: join(root, 'public'),
            env,
            stdio: 'ignore',
            detached: true,
        });
        const deadline = Date.now() + 20_000;
        while (!(await fetch(`http://127.0.0.1:${port}/up`).then((response) => response.ok, () => false))) {
            if (Date.now() > deadline) throw new Error('The server did not answer in 20 seconds.');
            await new Promise((resolve) => setTimeout(resolve, 200));
        }

        browser = await launch(engine);

        return await work({ browser, scenario, url: (slug, path = '/') => `http://${slug ? `${slug}.` : ''}localhost:${port}${path}` });
    } finally {
        await browser?.close();
        stop();
        process.off('exit', stop);
    }
}

/**
 * Contexto que anota o que nenhuma tela pode ter: erro no console e pedido a outro domínio.
 */
export async function openContext(browser, options) {
    const context = await browser.newContext({ locale: 'pt-BR', timezoneId: 'America/Sao_Paulo', ...options });
    const problems = [];
    context.on('request', (request) => {
        const { protocol, hostname } = new URL(request.url());
        if (protocol.startsWith('http') && !hostname.endsWith('localhost')) problems.push(`request to another domain: ${request.url()}`);
    });
    context.on('console', (message) => {
        if (message.type() === 'error') problems.push(`console: ${message.text()}`);
    });
    context.on('weberror', (error) => problems.push(`script: ${error.error().message}`));

    return { context, problems };
}
