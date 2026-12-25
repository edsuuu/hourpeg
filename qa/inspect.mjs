import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';

const axe = readFileSync(createRequire(import.meta.url).resolve('axe-core/axe.min.js'), 'utf8');

/**
 * Roda na página, ou só na folha aberta por cima dela: rolagem lateral, alvo pequeno, controle coberto, texto
 * cortado ou sobreposto, imagem quebrada, id repetido, campo sem nome, aviso em dobro e agenda fora de escala.
 */
function findProblems(minimumTarget) {
    const problems = [];
    const scope = document.querySelector('dialog:modal') ?? document.body;
    const name = (element) => (element.ariaLabel || element.textContent || element.id).trim().replace(/\s+/g, ' ').slice(0, 40);
    const isShown = (element) => element.checkVisibility({ visibilityProperty: true }) && !element.closest('.sr-only') && !(element.closest('thead')?.offsetWidth <= 1) && element.getClientRects().length > 0;
    const all = (selector) => [...scope.querySelectorAll(selector)].filter(isShown);
    const scrollers = [...scope.querySelectorAll('*')].filter((element) => /auto|scroll/.test(getComputedStyle(element).overflow));
    for (const scroller of scrollers) scroller.scrollTo(0, 0);

    const clippers = [...scope.querySelectorAll('*')].filter((element) => /auto|scroll|hidden|clip/.test(getComputedStyle(element).overflow));

    /** O que rolou para fora de uma área com rolagem própria não está na tela. */
    const isInSight = (element, box, frames = scrollers) => frames.every((scroller) => {
        if (scroller === element || !scroller.contains(element)) return true;
        const frame = scroller.getBoundingClientRect();

        return box.top >= frame.top - 1 && box.bottom <= frame.bottom + 1 && box.left >= frame.left - 1 && box.right <= frame.right + 1;
    });

    if (document.documentElement.scrollWidth > innerWidth) problems.push(`horizontal scroll: ${document.documentElement.scrollWidth} px`);
    if (minimumTarget >= 44) {
        for (const scroller of scrollers) if (isShown(scroller) && scroller.scrollWidth > scroller.clientWidth + 1) problems.push(`area scrolling sideways: ${name(scroller)}`);
    }

    for (const element of all('a, button, summary, input:not([type="hidden"]), select, textarea')) {
        const target = element.matches('[type="checkbox"], [type="radio"]') ? (element.closest('label') ?? element) : element;
        const box = target.getBoundingClientRect();
        // Meio pixel de folga: o navegador arredonda a caixa.
        if (box.width < minimumTarget - 0.5 || box.height < minimumTarget - 0.5) problems.push(`target of ${Math.round(box.width)}x${Math.round(box.height)}: ${name(target)}`);
        const top = document.elementFromPoint(box.x + box.width / 2, box.y + box.height / 2);
        if (top && isInSight(target, box) && !target.contains(top) && !top.contains(target)) problems.push(`covered control: ${name(target)} by ${name(top)}`);
    }

    for (const element of all('h1, h2, h3, p, li, dt, dd, td, a, button, label, strong, span, figcaption, summary, pre, code')) {
        // Contra a caixa com borda: o Firefox soma a borda do botão ao scrollWidth. O bloco da agenda esconde de propósito
        // o que não cabe inteiro, e findScaleProblems confere o resto.
        if (getComputedStyle(element).display !== 'inline' && element.clientWidth > 1 && !element.matches('.board-entry') && element.scrollWidth > element.offsetWidth + 1) problems.push(`clipped text: ${name(element)}`);
    }

    const boxes = [];
    const walker = document.createTreeWalker(scope, NodeFilter.SHOW_TEXT);
    const range = document.createRange();
    for (let node = walker.nextNode(); node; node = walker.nextNode()) {
        const element = node.parentElement;
        if (!node.textContent.trim() || element.closest('script, style, video, option, textarea, dialog:not(:modal)') || !isShown(element)) continue;
        range.selectNodeContents(node);
        for (const box of range.getClientRects()) if (isInSight(node, box, clippers)) boxes.push({ node, box });
    }
    boxes.sort((first, second) => first.box.top - second.box.top);
    for (const [index, first] of boxes.entries()) {
        for (let next = index + 1; next < boxes.length && boxes[next].box.top < first.box.bottom - 4; next++) {
            const second = boxes[next];
            const width = Math.min(first.box.right, second.box.right) - Math.max(first.box.left, second.box.left);
            const height = Math.min(first.box.bottom, second.box.bottom) - second.box.top;
            if (first.node !== second.node && width > 2 && height > 4) {
                problems.push(`overlapping text: "${first.node.textContent.trim().slice(0, 30)}" and "${second.node.textContent.trim().slice(0, 30)}"`);
            }
        }
    }

    problems.push(...findScaleProblems());

    for (const image of scope.querySelectorAll('img')) {
        if (isShown(image) && (!image.complete || !image.naturalWidth)) problems.push(`broken image: ${image.getAttribute('src')}`);
    }

    // O axe aceita um <label for> que caiu em outro campo de mesmo id.
    const ids = [...document.querySelectorAll('[id]')].map((element) => element.id);
    for (const id of new Set(ids.filter((id, index) => ids.indexOf(id) !== index))) problems.push(`repeated id: ${id}`);
    for (const field of all('input:not([type="hidden"]), select, textarea')) {
        if (!field.labels.length && !field.ariaLabel && !field.hasAttribute('aria-labelledby')) problems.push(`unnamed field: ${field.outerHTML.slice(0, 120)}`);
    }

    // Conta na página inteira: o defeito antigo era o mesmo aviso dentro e atrás da folha.
    for (const [selector, what] of [['[role="alert"][data-request-notice]', 'connection notice'], ['[data-status]:not(:empty)', 'status']]) {
        const shown = [...document.querySelectorAll(selector)].filter((element) => element.checkVisibility());
        if (shown.length > 1) problems.push(`${shown.length} times the same ${what}`);
        if (shown.length === 1 && !scope.contains(shown[0])) problems.push(`${what} behind the open sheet`);
    }

    return [...new Set(problems)];

    /**
     * Na agenda a altura é a duração. Fora das reservas curtas demais para o toque, toda linha de 5 minutos tem a
     * altura da ficha; a curta fica no mínimo do toque; e nenhum texto aparece partido na borda do bloco.
     */
    function findScaleProblems() {
        const ruler = scope.querySelector('.board-hours');
        if (!ruler) return [];
        const found = [];
        const heights = getComputedStyle(ruler).gridTemplateRows.split(' ').map(parseFloat);
        const unit = (innerWidth < 1024 ? 20 : 16) / 3;
        const minimum = innerWidth < 1024 ? 48 : 24;
        const entries = [...ruler.querySelectorAll('.board-entry')].filter(isShown).map((element) => {
            const [from, to] = element.style.gridRow.split('/').map((line) => parseInt(line, 10) - 1);

            return { element, from, to, isShort: (to - from) * unit < minimum + 2 };
        });
        const stretched = new Set(entries.filter(({ isShort }) => isShort).flatMap(({ from, to }) => heights.slice(from, to).map((_, index) => from + index)));

        for (const [row, height] of heights.entries()) {
            if (!stretched.has(row) && Math.abs(height - unit) > 0.1) found.push(`agenda out of scale: row ${row + 1} with ${height} px instead of ${unit.toFixed(2)}`);
        }
        for (const { element, from, to, isShort } of entries) {
            const box = element.getBoundingClientRect();
            const expected = isShort ? minimum : heights.slice(from, to).reduce((total, height) => total + height, -2);
            if (Math.abs(box.height - expected) > 1) found.push(`entry of ${(to - from) * 5} min with ${box.height.toFixed(1)} px instead of ${expected.toFixed(1)}: ${name(element)}`);

            const texts = document.createTreeWalker(element, NodeFilter.SHOW_TEXT);
            const line = document.createRange();
            for (let node = texts.nextNode(); node; node = texts.nextNode()) {
                line.selectNodeContents(node);
                for (const text of line.getClientRects()) {
                    const isBeside = text.left >= box.right - 1 || text.width <= 1;
                    if (!isBeside && isInSight(node, text, clippers.filter((clipper) => clipper !== element && element.contains(clipper))) && text.bottom > box.bottom + 1) found.push(`text cut by the entry: ${name(element)}`);
                }
            }
        }

        return found;
    }
}

export const inspect = (page, minimumTarget) => page.evaluate(findProblems, minimumTarget);

/** Só o que o axe chama de grave ou crítico reprova; o resto sai como aviso. */
export async function audit(page, label) {
    if (!(await page.evaluate(() => Boolean(globalThis.axe)))) await page.evaluate(axe);
    const { violations } = await page.evaluate(() => globalThis.axe.run(document, { resultTypes: ['violations'] }));
    const problems = [];
    for (const { id, impact, nodes } of violations) {
        const line = `axe ${impact} ${id}: ${nodes.slice(0, 3).map((node) => node.target.join(' ')).join(' | ')}`;
        if (['serious', 'critical'].includes(impact)) problems.push(line);
        else console.log(`warning ${label}: ${line}`);
    }

    return problems;
}
