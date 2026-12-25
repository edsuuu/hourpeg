import { readFileSync } from 'node:fs';
import { join } from 'node:path';
import { fileURLToPath } from 'node:url';

const css = readFileSync(join(fileURLToPath(import.meta.url), '../../resources/css/app.css'), 'utf8');
const themes = Object.fromEntries(css.split('prefers-color-scheme: dark', 2)
    .map((theme, index) => [['light', 'dark'][index], Object.fromEntries([...theme.matchAll(/--color-([\w-]+):\s*(#[0-9a-f]{6})/gi)].map(([, name, value]) => [name, value]))]));

const TEXT = 4.5;
const SHAPE = 3;
const PAIRS = [
    ...['canvas', 'surface', 'tint'].flatMap((background) => [
        ['ink', background, TEXT],
        ['ink-soft', background, TEXT],
        ['accent', background, TEXT],
        ['danger', background, TEXT],
    ]),
    ['ok', 'canvas', TEXT],
    ['ok', 'surface', TEXT],
    ['ok', 'ok-bg', TEXT],
    ['warn', 'warn-bg', TEXT],
    ['ink', 'warn-bg', TEXT],
    ['danger', 'danger-bg', TEXT],
    ['on-accent', 'accent', TEXT],
    ['on-booked', 'booked', TEXT],
    ['on-danger', 'danger', TEXT],
    ['booked', 'canvas', SHAPE],
    ['booked', 'surface', SHAPE],
];

function luminance(hex) {
    const [red, green, blue] = [1, 3, 5]
        .map((start) => parseInt(hex.slice(start, start + 2), 16) / 255)
        .map((channel) => (channel <= 0.04045 ? channel / 12.92 : ((channel + 0.055) / 1.055) ** 2.4));

    return 0.2126 * red + 0.7152 * green + 0.0722 * blue;
}

let failed = false;
for (const [theme, tokens] of Object.entries(themes)) {
    for (const [front, back, minimum] of PAIRS) {
        if (!tokens[front] || !tokens[back]) throw new Error(`Token without a value in app.css (${theme}): ${front} or ${back}`);
        const [light, dark] = [luminance(tokens[front]), luminance(tokens[back])].sort((first, second) => second - first);
        const ratio = (light + 0.05) / (dark + 0.05);
        failed ||= ratio < minimum;
        console.log(`${ratio < minimum ? 'FAIL' : 'ok  '} ${ratio.toFixed(2)} (minimum ${minimum}) ${theme}: ${front} on ${back}`);
    }
}
process.exit(failed ? 1 : 0);
