// Confere que site/ abre direto do disco: todo arquivo local citado existe e toda âncora tem destino.
// Uso: node qa/check-site.mjs [--sem-midia] [pasta do site]
import { existsSync, readFileSync } from 'node:fs';
import { resolve, sep } from 'node:path';

const args = process.argv.slice(2);
const skipMedia = args.includes('--sem-midia');
const site = resolve(args.find((arg) => !arg.startsWith('--')) ?? new URL('../site', import.meta.url).pathname);
const failures = [];
let checked = 0;

const read = (name) => {
    const path = resolve(site, name);

    return existsSync(path) ? readFileSync(path, 'utf8').replace(/<!--[\s\S]*?-->|\/\*[\s\S]*?\*\//g, '') : null;
};

const html = read('index.html');

if (html === null) {
    console.log('FALHA index.html não existe');
    process.exit(1);
}

const ids = new Set([...html.matchAll(/\sid="([^"]+)"/g)].map(([, id]) => id));
const references = [
    ...[...html.matchAll(/\s(?:src|href|poster|srcset)="([^"]*)"/g)].map(([, value]) => value),
    ...[...(read('site.css') ?? '').matchAll(/url\(\s*['"]?([^'")]+)/g)].map(([, value]) => value),
];

for (const reference of references) {
    if (/^(https?:|mailto:|data:)/.test(reference)) {
        continue;
    }

    if (reference.startsWith('#')) {
        if (!ids.has(reference.slice(1))) {
            failures.push(`${reference}: não há elemento com esse id`);
        }

        continue;
    }

    const file = decodeURI(reference.split(/[?#]/)[0]);
    const path = resolve(site, file);

    // Caminho absoluto ou acima de site/ quebra no disco ou no GitHub Pages.
    if (file.startsWith('/') || !path.startsWith(site + sep)) {
        failures.push(`${reference}: aponta para fora de site/`);
        continue;
    }

    if (skipMedia && path.startsWith(resolve(site, 'media') + sep)) {
        continue;
    }

    checked++;

    if (!existsSync(path)) {
        failures.push(`${reference}: arquivo não existe`);
    }
}

failures.forEach((failure) => console.log(`FALHA ${failure}`));
console.log(failures.length === 0 ? `${checked} arquivos locais conferidos${skipMedia ? ', sem a mídia' : ''}.` : `${failures.length} problema(s).`);
process.exit(failures.length === 0 ? 0 : 1);
