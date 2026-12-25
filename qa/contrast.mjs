// Confere o contraste AA dos pares de cor usados nas telas, nos dois temas.
// Uso: node qa/contrast.mjs [arquivo de tokens]
import { readFileSync } from 'node:fs';

const file = process.argv[2] ?? new URL('../resources/css/tokens.css', import.meta.url);
const css = readFileSync(file, 'utf8');

const TEXT = 4.5;
const SHAPE = 3;

const statuses = ['quote', 'held', 'confirmed', 'done', 'cancelled', 'danger'];
const papers = ['paper', 'surface', 'surface-2'];

const pairs = [
    ...papers.flatMap((paper) => [
        ['ink', paper, TEXT],
        ['ink-2', paper, TEXT],
        ['line-strong', paper, SHAPE],
        ['focus', paper, SHAPE],
        ['danger-ink', paper, TEXT],
        ['done-ink', paper, TEXT],
        ['confirmed-ink', paper, TEXT],
    ]),
    ...statuses.map((status) => [`${status}-ink`, `${status}-bg`, TEXT]),
    ...statuses.map((status) => [`${status}-ink`, 'paper', TEXT]),
    ...['quote', 'held', 'confirmed'].map((status) => ['ink', `${status}-bg`, TEXT]),
    ['danger-bg', 'danger-ink', TEXT],
    ['brand', 'paper', TEXT],
    ['brand', 'surface', TEXT],
    ['brand-ink', 'brand', TEXT],
    ['brand-ink', 'brand-strong', TEXT],
    ['cover-ink', 'cover', TEXT],
    ['ink-2', 'desk', TEXT],
    ['line-strong', 'desk', SHAPE],
];

const read = (selector) => {
    const block = css.match(new RegExp(`${selector}\\s*\\{([^}]*)\\}`))?.[1] ?? '';

    return Object.fromEntries([...block.matchAll(/--([\w-]+):\s*(#[0-9a-f]{6})\b/gi)].map(([, name, hex]) => [name, hex]));
};

const luminance = (hex) => {
    const [red, green, blue] = [1, 3, 5].map((start) => {
        const channel = parseInt(hex.slice(start, start + 2), 16) / 255;

        return channel <= 0.04045 ? channel / 12.92 : ((channel + 0.055) / 1.055) ** 2.4;
    });

    return 0.2126 * red + 0.7152 * green + 0.0722 * blue;
};

const contrast = (one, other) => {
    const [dark, light] = [luminance(one), luminance(other)].sort((a, b) => a - b);

    return (light + 0.05) / (dark + 0.05);
};

console.assert(contrast('#000000', '#ffffff') === 21, 'preto no branco é 21:1');

const light = read(':root');
const themes = { claro: light, escuro: { ...light, ...read('\\.dark') } };
let failures = 0;

for (const [theme, tokens] of Object.entries(themes)) {
    for (const [front, back, minimum] of pairs) {
        const ratio = tokens[front] && tokens[back] ? contrast(tokens[front], tokens[back]) : 0;
        const passes = ratio >= minimum;

        failures += passes ? 0 : 1;
        console.log(`${passes ? 'ok   ' : 'FALHA'} ${theme.padEnd(6)} ${ratio.toFixed(2).padStart(5)}:1 (mín. ${minimum}) --${front} sobre --${back}`);
    }
}

console.log(failures === 0 ? `\n${pairs.length * 2} pares passam em AA.` : `\n${failures} par(es) abaixo de AA ou sem token.`);
process.exit(failures === 0 ? 0 : 1);
