// QA do zero pelo navegador, sem janela. Roda contra um clone descartável que já passou por `composer setup`:
// APAGA o banco dele e grava os prints e o vídeo em site/media/ deste repositório.
// Uso: QA_APP=/private/tmp/<clone> node qa/roteiro.mjs   (Chrome instalado e ffmpeg no PATH)
// Também grava todas as telas em docs/evidencias/design/. QA_PORT muda a primeira das nove portas tentadas (padrão 4191).
import { execFileSync, spawn } from 'node:child_process';
import { mkdirSync, mkdtempSync, openSync, readFileSync, realpathSync, rmSync, writeFileSync } from 'node:fs';
import { createServer } from 'node:net';
import { fileURLToPath } from 'node:url';
import { chromium } from '@playwright/test';

const app = realpathSync(process.env.QA_APP ?? '.');
if (!app.startsWith('/private/tmp/') && !app.startsWith('/tmp/')) {
    console.error('QA_APP precisa apontar para um clone em /private/tmp: o roteiro apaga o banco.');
    process.exit(2);
}

const media = fileURLToPath(new URL('../site/media/', import.meta.url));
const evidence = fileURLToPath(new URL('../docs/evidencias/design/', import.meta.url));
const shots = `${app}/../shots`;
const frames = mkdtempSync(`${app}/../frames-`);
mkdirSync(media, { recursive: true });
mkdirSync(evidence, { recursive: true });
mkdirSync(shots, { recursive: true });

const artisan = (...args) => execFileSync('php', ['artisan', ...args], { cwd: app, encoding: 'utf8' });
const sql = (query) => execFileSync('sqlite3', [`${app}/database/database.sqlite`, query], { encoding: 'utf8', stdio: 'pipe' }).trim();

const results = [];
const check = (criterion, name, ok, detail = '') => {
    results.push({ criterion, name, ok: Boolean(ok) });
    console.log(`${ok ? 'ok  ' : 'FALHA'} [${criterion}] ${name}${detail ? ` -> ${detail}` : ''}`);
};
const scenario = async (name, run) => {
    console.log(`\n## ${name}`);
    try {
        await run();
    } catch (error) {
        check('-', `cenário "${name}" interrompido`, false, error.message.split('\n').slice(0, 4).join(' '));
    }
};

const freePort = async () => {
    // 4190 fica de fora: o fetch recusa essa porta ("bad port").
    const first = Number(process.env.QA_PORT ?? 4191);
    for (let port = first; port < first + 9; port++) {
        const free = await new Promise((resolve) => {
            const probe = createServer().once('error', () => resolve(false));
            probe.listen(port, '127.0.0.1', () => probe.close(() => resolve(true)));
        });
        if (free) return port;
    }
    throw new Error(`sem porta livre a partir da ${first}`);
};

let server = null;
let base = '';
const startServer = async () => {
    const port = await freePort();
    base = `http://127.0.0.1:${port}`;
    const log = openSync(`${shots}/servidor.log`, 'a');
    // --no-reload é o que faz o artisan respeitar PHP_CLI_SERVER_WORKERS.
    server = spawn('php', ['artisan', 'serve', '--host=127.0.0.1', `--port=${port}`, '--no-reload'], {
        cwd: app, detached: true, stdio: ['ignore', log, log], env: { ...process.env, PHP_CLI_SERVER_WORKERS: '4' },
    });
    for (let attempt = 0; attempt < 300; attempt++) {
        if (await fetch(`${base}/login`).then((response) => response.ok).catch(() => false)) return;
        await new Promise((resolve) => setTimeout(resolve, 100));
    }
    throw new Error(`servidor não subiu em ${base}: ${readFileSync(`${shots}/servidor.log`, 'utf8').slice(-600)}`);
};
const stopServer = async () => {
    if (!server) return;
    try { process.kill(-server.pid); } catch { /* já saiu */ }
    server = null;
    await new Promise((resolve) => setTimeout(resolve, 800));
};

const day = (offset) => {
    const date = new Date();
    date.setDate(date.getDate() + offset);
    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
};
const nextFriday = (from) => {
    let offset = from;
    while (new Date(`${day(offset)}T12:00`).getDay() !== 5) offset++;
    return offset;
};

let browser;
const consoleErrors = new Set();
const inFlight = new WeakMap();
const open = async (options = {}) => {
    const context = await browser.newContext({ baseURL: base, viewport: { width: 1440, height: 900 }, locale: 'pt-BR', ...options });
    const page = await context.newPage();
    page.setDefaultTimeout(10000);
    const pending = new Set();
    inFlight.set(page, pending);
    // Só os fetch do Livewire: um pedido abortado pela troca de página nunca termina e ficaria na conta.
    page.on('request', (request) => request.resourceType() === 'fetch' && pending.add(request));
    page.on('framenavigated', (frame) => frame === page.mainFrame() && pending.clear());
    page.on('requestfinished', (request) => pending.delete(request));
    page.on('requestfailed', (request) => pending.delete(request));
    page.on('pageerror', (error) => consoleErrors.add(`${new URL(page.url()).pathname}: ${error.message}`));
    page.on('console', (message) => message.type() === 'error' && consoleErrors.add(`${new URL(page.url()).pathname}: ${message.text()}`));
    return page;
};
// O estado "networkidle" do Playwright não volta a valer depois do primeiro carregamento, então uma chamada do
// Livewire numa máquina ocupada passava sem ser esperada. Aqui conta os pedidos ainda abertos.
const settle = async (page) => {
    const pending = inFlight.get(page);
    for (let quiet = 0, waited = 0; quiet < 6 && waited < 200; waited++) {
        await page.waitForTimeout(50);
        quiet = pending?.size ? 0 : quiet + 1;
    }
    await page.waitForLoadState('load');
};
const go = async (page, path) => {
    await page.goto(path);
    await settle(page);
};
const login = async (page, email, password) => {
    await go(page, '/login');
    await page.getByRole('textbox', { name: 'E-mail' }).fill(email);
    await page.getByRole('textbox', { name: 'Senha' }).fill(password);
    await page.getByRole('button', { name: 'Entrar' }).click();
    await settle(page);
};
const button = (page, name, exact = true) => page.getByRole('button', { name, exact });
const dialog = (page) => page.locator('dialog[open]');
const toasts = async (page) => (await page.getByRole('status').allInnerTexts()).join(' ').replace(/\s+/g, ' ').trim();
const alerts = async (page) => (await page.getByRole('alert').allInnerTexts()).join(' ').replace(/\s+/g, ' ').trim();
const main = async (page) => (await page.locator('main').innerText()).replace(/\s+/g, ' ');
const noSideScroll = (page) => page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth);
// Texto que termina em reticências porque não coube, em qualquer parte visível da tela.
const cutTexts = (page) => page.evaluate(() => [...document.querySelectorAll('body *')]
    .filter((node) => getComputedStyle(node).textOverflow === 'ellipsis' && node.scrollWidth > node.clientWidth && node.checkVisibility({ visibilityProperty: true }))
    .map((node) => node.textContent.trim()));
// Sem animações o print mostra o fim da transição, não o menu no meio do caminho.
const keep = (page, name, options = {}) => page.screenshot({ path: `${evidence}${name}.jpg`, type: 'jpeg', quality: 78, animations: 'disabled', ...options });
const openAccount = async (page) => {
    await button(page, /^Conta de/).click();
    await page.getByRole('link', { name: 'Minha conta' }).waitFor();
    await page.waitForTimeout(300);
};
const partyId = (page) => Number(new URL(page.url()).pathname.split('/')[2]);

const createQuote = async (page, { title, customer = 'Marina Exemplo', space = 'Salão Principal', start, from, end = start, to, guests = 80, discount }) => {
    await go(page, '/festas/nova');
    await page.getByRole('textbox', { name: 'Título' }).fill(title);
    await page.getByRole('combobox', { name: 'Cliente' }).selectOption({ label: customer });
    await page.getByRole('combobox', { name: 'Espaço' }).selectOption({ label: space });
    await page.getByLabel('Data de início').fill(start);
    await page.getByLabel('Hora de início').fill(from);
    await page.getByLabel('Data do fim').fill(end);
    await page.getByLabel('Hora do fim').fill(to);
    await page.getByRole('spinbutton', { name: 'Convidados' }).fill(String(guests));
    if (discount) await page.getByRole('textbox', { name: 'Desconto (R$)' }).fill(discount);
    await button(page, 'Criar orçamento').click();
    await page.waitForURL(/\/festas\/\d+/, { timeout: 4000 }).catch(() => {});
    await settle(page);
    return /\/festas\/\d+/.test(page.url()) ? partyId(page) : null;
};
// Espera a resposta da reserva aparecer: o aviso de sucesso some em 6 s, então não dá para ler tarde nem cedo.
const answer = async (page) => {
    await page.getByRole('status').filter({ hasText: /Data reservada|Espaço ocupado/ }).first().waitFor({ timeout: 30000 }).catch(() => {});
    return toasts(page);
};
const hold = async (page) => {
    await button(page, 'Reservar').click();
    await dialog(page).getByRole('button', { name: 'Reservar' }).click();
    const message = await answer(page);
    await settle(page);
    return message;
};

// Teclado de verdade: anda com Tab até o alvo e anota todo foco sem contorno pelo caminho.
const unseen = new Set();
let focusStops = 0;
// Ações depois das quais o foco sumiu (voltou para o <body>).
const lostFocus = [];
const tabTo = async (page, target) => {
    const element = target.first();
    await element.waitFor();
    for (let presses = 0; presses < 200; presses++) {
        if (await element.evaluate((node) => node === document.activeElement)) return;
        await page.keyboard.press('Tab');
        const stop = await page.evaluate(() => {
            const node = document.activeElement;
            if (!node || node === document.body) return null;
            const style = getComputedStyle(node);
            return {
                visible: style.outlineStyle !== 'none' && parseFloat(style.outlineWidth) > 0,
                label: `${node.tagName.toLowerCase()}[${node.getAttribute('type') ?? ''}] ${(node.getAttribute('aria-label') ?? node.textContent ?? '').trim().slice(0, 40)}`,
            };
        });
        if (stop) {
            focusStops++;
            if (!stop.visible) unseen.add(stop.label);
        }
    }
    throw new Error(`Tab não chegou em ${target}`);
};
const press = async (page, target, key = 'Enter') => {
    await tabTo(page, target);
    const name = await target.first().evaluate((node) => (node.getAttribute('aria-label') ?? node.textContent).trim().replace(/\s+/g, ' '));
    await page.keyboard.press(key);
    await settle(page);
    await page.waitForTimeout(500);
    if (await page.evaluate(() => document.activeElement === document.body)) lostFocus.push(name);
};
const type = async (page, target, text) => {
    await tabTo(page, target);
    await page.keyboard.press('Meta+A');
    await page.keyboard.type(text, { delay: 25 });
};
// Campos nativos de data e hora: digita na ordem pt-BR, sem usar o mouse.
const typeDate = async (page, target, iso) => {
    await tabTo(page, target);
    const [year, month, date] = iso.split('-');
    await page.keyboard.type(`${date}${month}${year}`, { delay: 20 });
    const value = await target.inputValue();
    if (value !== iso) throw new Error(`data digitada virou ${value}, esperado ${iso}`);
};
const typeTime = async (page, target, time) => {
    await tabTo(page, target);
    await page.keyboard.type(time.replace(':', ''), { delay: 20 });
    const value = await target.inputValue();
    if (value !== time) throw new Error(`hora digitada virou ${value}, esperado ${time}`);
};

const record = async (page) => {
    const session = await page.context().newCDPSession(page);
    const captured = [];
    session.on('Page.screencastFrame', ({ data, metadata, sessionId }) => {
        const file = `${frames}/${String(captured.length).padStart(5, '0')}.jpg`;
        writeFileSync(file, Buffer.from(data, 'base64'));
        captured.push({ file, at: metadata.timestamp });
        session.send('Page.screencastFrameAck', { sessionId }).catch(() => {});
    });
    await session.send('Page.startScreencast', { format: 'jpeg', quality: 90, maxWidth: 1280, maxHeight: 800 });
    return async (output) => {
        await session.send('Page.stopScreencast');
        // Cada quadro dura até o próximo, no máximo 1,5 s, para a espera não virar tela parada.
        const list = captured.map(({ file, at }, index) => `file '${file}'\nduration ${Math.min((captured[index + 1]?.at ?? at + 2) - at, 1.5).toFixed(3)}`);
        writeFileSync(`${frames}/list.txt`, `${list.join('\n')}\nfile '${captured.at(-1).file}'\n`);
        execFileSync('ffmpeg', ['-y', '-loglevel', 'error', '-f', 'concat', '-safe', '0', '-i', `${frames}/list.txt`, '-vf', 'fps=25,scale=1280:800:out_range=tv,format=yuv420p', '-c:v', 'libx264', '-crf', '26', '-movflags', '+faststart', '-an', output]);
        return captured.length;
    };
};

// As três folhas da primeira dobra: todos os espaços e cada salão. Quem chama já abriu o calendário.
const keepHalls = async (page, suffix) => {
    for (const [label, name] of [['Todos', ''], ['Salão Principal', '-salao'], ['Jardim', '-jardim']]) {
        await page.getByRole('combobox', { name: 'Espaço' }).selectOption({ label });
        await settle(page);
        await page.waitForTimeout(400);
        await page.screenshot({ path: `${media}calendario${name}${suffix}.png` });
    }
};

const readmeBlock = (title) => readFileSync(`${app}/README.md`, 'utf8').split(`## ${title}`)[1].match(/```bash\n([\s\S]*?)```/)[1].trim();

try {
    artisan('migrate:fresh', '--force');
    const password = artisan('db:seed', '--class=DemoSeeder').match(/Senha: (\S+)/)[1];
    const managerEmail = 'gerente@hallday.test';
    const attendantEmail = 'atendente@hallday.test';

    await startServer();
    browser = await chromium.launch({ channel: 'chrome', args: ['--lang=pt-BR'] });
    const manager = await open();

    await scenario('login e rotas que não existem', async () => {
        await go(manager, '/login');
        const links = await manager.getByRole('link').allInnerTexts();
        check(19, 'tela de login sem link de senha esquecida nem de cadastro', !links.some((text) => /esquec|redefin|cadastr|criar conta/i.test(text)), links.join(', '));
        for (const path of ['/register', '/forgot-password']) {
            const status = (await fetch(base + path)).status;
            check(19, `${path} não existe`, status === 404, `HTTP ${status}`);
        }
        await login(manager, managerEmail, password);
        check(1, 'login cai no painel', manager.url().endsWith('/hoje'), manager.url().replace(base, ''));
        await go(manager, '/calendario');
        check(1, 'calendário aberto', await manager.getByRole('table', { name: /Festas de/ }).isVisible());
        await go(manager, '/conta/perfil');
        check(19, 'perfil sem apagar a própria conta', !/apagar|excluir/i.test(await main(manager)));
    });

    await scenario('calendário, painel e celular (prints da demonstração)', async () => {
        // O tema é lido quando a página abre.
        await manager.emulateMedia({ colorScheme: 'dark' });
        await go(manager, '/hoje');
        await manager.screenshot({ path: `${media}hoje-escuro.png` });
        await go(manager, '/calendario');
        await keepHalls(manager, '-escuro');
        await manager.setViewportSize({ width: 375, height: 812 });
        await go(manager, '/calendario');
        await keepHalls(manager, '-375-escuro');
        await manager.setViewportSize({ width: 1440, height: 900 });
        await manager.emulateMedia({ colorScheme: 'light' });
        await go(manager, '/calendario');
        const styles = await manager.locator('table a').evaluateAll((links) => links.map((link) => {
            const status = ['Orçamento', 'Pré-reserva', 'Confirmada', 'Realizada'].find((word) => link.innerText.includes(word));
            const box = [link, ...link.querySelectorAll('*'), link.parentElement].map((node) => getComputedStyle(node)).find((style) => parseFloat(style.borderTopWidth) > 0);
            return [status, box ? `${box.borderTopStyle} ${box.borderTopWidth}` : 'sem borda'];
        }));
        const byStatus = Object.fromEntries(styles);
        check(8, 'toda festa do mês mostra a situação em texto', styles.length > 0 && styles.every(([status]) => status), `${styles.length} entradas`);
        check(8, 'situação também pelo tipo de borda', new Set(Object.values(byStatus)).size >= 3, JSON.stringify(byStatus));
        await keepHalls(manager, '');
        // Com o filtro ligado a entrada omite o nome do espaço, então confere pelo id de cada festa no banco.
        const ids = await manager.locator('table a').evaluateAll((links) => [...new Set(links.map((link) => link.pathname.split('/').pop()))]);
        const spaces = sql(`select group_concat(distinct s.name) from parties p join spaces s on s.id=p.space_id where p.id in (${ids.join(',') || 0})`);
        check(8, 'filtro por espaço', spaces === 'Jardim', `${ids.length} festas, espaços: ${spaces}`);
        await manager.getByRole('combobox', { name: 'Espaço' }).selectOption({ label: 'Todos' });
        await settle(manager);
        const month = await manager.locator('h1').innerText();
        await manager.getByRole('button', { name: /Próximo mês/ }).click();
        await settle(manager);
        check(8, 'navegação entre meses', (await manager.locator('h1').innerText()) !== month, `${month} -> ${await manager.locator('h1').innerText()}`);

        await go(manager, '/hoje');
        await manager.screenshot({ path: `${media}hoje.png` });
        const today = await main(manager);
        for (const title of [/Festas em andamento e nos próximos 7 dias/, /Parcelas que vencem em 7 dias/, /Parcelas atrasadas/, /Pré-reservas vencidas/, /Tarefas atrasadas/]) {
            check(18, `painel Hoje tem ${title.source}`, title.test(today));
        }
        const hrefs = await manager.locator('main a').evaluateAll((links) => links.map((link) => link.href));
        check(18, 'cada item do painel tem link para a festa', hrefs.length > 0 && hrefs.every((href) => /\/festas\/\d+/.test(href)), `${hrefs.length} links`);

        await manager.setViewportSize({ width: 375, height: 812 });
        await go(manager, '/calendario');
        check(8, '375 px: calendário sem rolagem horizontal', await noSideScroll(manager));
        const widths = await manager.locator('main a[href*="/festas/"]:visible:not([href$="/nova"])').evaluateAll((links) => links.map((link) => Math.round(link.getBoundingClientRect().width)));
        const free = await manager.getByText(/sem festas/).locator('visible=true').count();
        check(8, '375 px: o mês vira lista por dia', widths.length > 0 && Math.min(...widths) > 220 && free > 0, `${widths.length} festas em linha própria, a mais estreita com ${Math.min(...widths)} px; ${free} faixas "sem festas"`);
        await keepHalls(manager, '-375');
        await manager.setViewportSize({ width: 1440, height: 900 });
    });

    await scenario('conflito na ficha (print)', async () => {
        await go(manager, '/festas/4');
        const before = sql('select count(*) from occupancies');
        const message = await hold(manager);
        check(2, 'reserva sobreposta é recusada e cita a festa', /Espaço ocupado por "Aniversário de 15 anos"/.test(message), message);
        check(2, 'recusa não grava nada', sql('select count(*) from occupancies') === before && /Situação: Orçamento|Orçamento/.test(await main(manager)));
        await manager.screenshot({ path: `${media}conflito.png` });
        await keep(manager, 'estado-conflito');
    });

    await scenario('orçamento: total, preço congelado e impressão', async () => {
        await go(manager, '/festas/nova');
        await manager.getByRole('textbox', { name: 'Título' }).fill('Formatura Horizonte');
        await manager.getByRole('checkbox', { name: 'Cadastrar cliente novo' }).check();
        await manager.getByRole('textbox', { name: 'Nome do cliente' }).fill('Comissão Horizonte (fictícia)');
        await manager.getByRole('textbox', { name: 'Telefone' }).fill('(11) 90000-0009');
        await manager.getByRole('textbox', { name: 'E-mail' }).fill('comissao@example.com');
        await manager.getByRole('combobox', { name: 'Espaço' }).selectOption({ label: 'Salão Principal' });
        await manager.getByLabel('Data de início').fill(day(45));
        await manager.getByLabel('Hora de início').fill('19:00');
        await manager.getByLabel('Data do fim').fill(day(45));
        await manager.getByLabel('Hora do fim').fill('23:00');
        await manager.getByRole('spinbutton', { name: 'Convidados' }).fill('120');
        await button(manager, 'Criar orçamento').click();
        await manager.waitForURL(/\/festas\/\d+/);
        await settle(manager);
        const id = partyId(manager);
        await manager.getByRole('combobox', { name: 'Pacote' }).selectOption({ label: 'Buffet completo' });
        await button(manager, 'Adicionar pacote').click();
        await settle(manager);
        await button(manager, 'Adicionar extra').click();
        await settle(manager);
        await manager.getByRole('textbox', { name: 'Descrição' }).last().fill('Mesa de doces');
        await manager.getByRole('spinbutton', { name: 'Quantidade' }).last().fill('3');
        await manager.getByRole('textbox', { name: 'Preço (R$)' }).last().fill('33,33');
        await manager.getByRole('textbox', { name: 'Desconto (R$)' }).fill('150,00');
        const save = async () => {
            await button(manager, 'Salvar orçamento').click();
            await settle(manager);
        };
        await save();
        check(9, '120 convidados: R$ 13.237,99', (await main(manager)).includes('R$ 13.237,99'), await toasts(manager));
        await manager.getByRole('spinbutton', { name: 'Convidados' }).fill('121');
        await save();
        check(9, '121 convidados: R$ 13.327,89', (await main(manager)).includes('R$ 13.327,89'));
        await manager.getByRole('spinbutton', { name: 'Convidados' }).fill('120');
        await save();
        await manager.getByRole('textbox', { name: 'Desconto (R$)' }).fill('99.999,00');
        await save();
        await keep(manager, 'estado-desconto-recusado');
        const refusal = `${await alerts(manager)} ${await toasts(manager)} ${await main(manager)}`.match(/O desconto não pode[^.]*soma[^(]*/)?.[0] ?? '';
        await go(manager, `/festas/${id}`);
        check(9, 'desconto maior que os itens é recusado ao editar', refusal !== '' && (await main(manager)).includes('R$ 13.237,99'), refusal || 'sem aviso de recusa');

        const before = sql('select count(*) from parties');
        const rejected = await createQuote(manager, { title: 'Desconto impossível', start: day(46), from: '10:00', to: '12:00', discount: '99.999,00' });
        check(9, 'desconto maior que os itens é recusado ao criar', rejected === null && sql('select count(*) from parties') === before, (await main(manager)).match(/[Dd]esconto [^.]*(maior|passa)[^.]*\./)?.[0] ?? await toasts(manager));

        await go(manager, '/configuracoes/pacotes');
        await button(manager, 'Editar Buffet completo').click();
        await settle(manager);
        await manager.getByRole('textbox', { name: 'Preço (R$)' }).fill('99,90');
        await button(manager, 'Salvar pacote').click();
        await settle(manager);
        const changed = (await main(manager)).includes('R$ 99,90');
        await go(manager, `/festas/${id}`);
        check(10, 'mudar o preço do pacote não altera o orçamento', changed && (await main(manager)).includes('R$ 13.237,99'));
        await go(manager, '/configuracoes/espacos');
        await manager.getByRole('button', { name: /Editar Salão Principal/ }).click();
        await settle(manager);
        await manager.getByRole('textbox', { name: /Preço|Locação/ }).fill('2.900,00');
        await manager.getByRole('button', { name: /Salvar/ }).click();
        await settle(manager);
        const spaceChanged = (await main(manager)).includes('2.900,00');
        await go(manager, `/festas/${id}`);
        check(10, 'mudar o preço do espaço não altera o orçamento', spaceChanged && (await main(manager)).includes('R$ 13.237,99'));

        await go(manager, `/festas/${id}/orcamento/imprimir`);
        await manager.emulateMedia({ media: 'print' });
        const printed = (await manager.locator('body').innerText()).replace(/\s+/g, ' ');
        check(11, 'impressão sem menus', !(await manager.locator('nav:visible, aside:visible, button:visible').count()));
        check(11, 'impressão com itens, total e validade', /Mesa de doces/.test(printed) && printed.includes('R$ 13.237,99') && /[Vv]álido até \d{2}\/\d{2}\/\d{4}/.test(printed));
        await keep(manager, 'papel-orcamento', { fullPage: true });
        // Sem isto a aba segue em modo de impressão, que esconde o menu e os avisos.
        await manager.emulateMedia({ media: null });

        // Zoom de 120%: mesmo 1440x900, com o texto legível quando a página do projeto reduz a imagem.
        const zoomed = await open({ viewport: { width: 1200, height: 750 }, deviceScaleFactor: 1.2 });
        await login(zoomed, managerEmail, password);
        await go(zoomed, `/festas/${id}/orcamento/imprimir`);
        await zoomed.screenshot({ path: `${media}orcamento.png` });
        await zoomed.context().close();
    });

    let cycleId;
    await scenario('ciclo completo só com teclado (vídeo)', async () => {
        const page = await open({ viewport: { width: 1280, height: 800 } });
        await login(page, managerEmail, password);
        await go(page, '/calendario');
        const stop = await record(page);
        await press(page, page.getByRole('link', { name: 'Novo orçamento' }));
        await type(page, page.getByRole('textbox', { name: 'Título' }), 'Noite de Autógrafos');
        await tabTo(page, page.getByRole('combobox', { name: 'Cliente' }));
        await page.keyboard.type('Rafael');
        await tabTo(page, page.getByRole('combobox', { name: 'Espaço' }));
        await page.keyboard.type('Jardim');
        await typeDate(page, page.getByLabel('Data de início'), day(-1));
        await typeTime(page, page.getByLabel('Hora de início'), '09:00');
        await typeDate(page, page.getByLabel('Data do fim'), day(-1));
        await typeTime(page, page.getByLabel('Hora do fim'), '11:00');
        await type(page, page.getByRole('spinbutton', { name: 'Convidados' }), '60');
        await press(page, button(page, 'Criar orçamento'));
        await page.waitForURL(/\/festas\/\d+/);
        await settle(page);
        cycleId = partyId(page);
        check(17, 'passo 1: orçamento criado pelo teclado', cycleId > 0);
        check(17, 'não dá para realizar um orçamento', !(await button(page, 'Marcar como realizada').count()));

        await press(page, button(page, 'Reservar'));
        const confirm = dialog(page).getByRole('button', { name: 'Reservar' });
        await tabTo(page, confirm);
        await confirm.dblclick();
        await settle(page);
        await page.waitForTimeout(500);
        if (await page.evaluate(() => document.activeElement === document.body)) lostFocus.push('Reservar (confirmação)');
        check(17, 'passo 2: pré-reserva', /Pré-reserva/.test(await main(page)), await toasts(page));
        const logged = sql(`select group_concat(action) from party_logs where party_id=${cycleId}`);
        check(17, 'clique duplo em Reservar grava uma reserva só', logged.split(',').length === 2, `histórico: ${logged}`);

        await press(page, button(page, 'Parcelas'));
        await press(page, button(page, 'Gerar plano'));
        await type(page, dialog(page).getByRole('textbox', { name: 'Sinal (R$)' }), '500,00');
        await type(page, dialog(page).getByRole('spinbutton', { name: /Parcelas mensais/ }), '3');
        await typeDate(page, dialog(page).getByLabel(/Primeiro vencimento/), day(-40));
        await press(page, dialog(page).getByRole('button', { name: 'Gerar', exact: true }));
        await press(page, button(page, 'Registrar pagamento da parcela 1'));
        await tabTo(page, dialog(page).getByRole('combobox', { name: 'Forma de pagamento' }));
        await page.keyboard.type('Pix');
        await press(page, dialog(page).getByRole('button', { name: 'Registrar' }));
        check(14, 'sinal pago registra data, forma e usuário', sql(`select paid_at is not null and payment_method is not null and paid_by is not null from installments where party_id=${cycleId} and number=1`) === '1', await toasts(page));
        check(14, 'parcela paga não oferece pagar de novo', !(await button(page, 'Registrar pagamento da parcela 1').count()));
        check(14, 'parcela vencida aparece como atrasada', /Atrasada/.test(await main(page)));

        await press(page, button(page, 'Contrato'));
        check(17, 'não dá para confirmar sem contrato', !(await button(page, 'Registrar assinatura').count()));
        await press(page, button(page, 'Gerar contrato'));
        const contract = await main(page);
        check(15, 'contrato com cliente, espaço, data, horário, itens, total e parcelas', ['Rafael Exemplo', 'Jardim', '09:00', '11:00', 'Locação: Jardim', 'Parcela 1'].every((part) => contract.includes(part)) && /Total: R\$/.test(contract));
        await press(page, button(page, 'Registrar assinatura'));
        await press(page, dialog(page).getByRole('button', { name: 'Confirmar festa' }));
        await page.waitForTimeout(800);
        check(17, 'passo 3: contrato assinado, festa confirmada', /Confirmada/.test(await main(page)), await toasts(page));
        check(15, 'contrato assinado não oferece gerar de novo', !(await button(page, 'Gerar de novo').count()));

        await press(page, button(page, 'Tarefas'));
        const tasks = sql(`select count(*) from tasks where party_id=${cycleId}`);
        check(16, 'festa confirmada recebe as tarefas do modelo', Number(tasks) > 0, `${tasks} tarefas`);
        await press(page, page.getByRole('button', { name: /^Concluir / }));
        check(16, 'concluir tarefa', sql(`select count(*) from tasks where party_id=${cycleId} and done_at is not null`) === '1');
        await type(page, page.getByRole('textbox', { name: 'Nova tarefa' }), 'Separar as cadeiras');
        await tabTo(page, page.getByRole('combobox', { name: 'Responsável', exact: true }));
        await page.keyboard.type('Atendente');
        await press(page, button(page, 'Adicionar'));
        check(16, 'adicionar e atribuir tarefa', sql(`select u.role from tasks t join users u on u.id=t.assignee_id where t.party_id=${cycleId} and t.title='Separar as cadeiras'`) === 'attendant');

        await press(page, button(page, 'Marcar como realizada'));
        if (await dialog(page).count()) await press(page, dialog(page).getByRole('button', { name: /realizada/i }));
        check(17, 'passo 4: festa realizada', sql(`select status from parties where id=${cycleId}`) === 'done', await toasts(page));
        await press(page, button(page, 'Histórico'));
        const history = await main(page);
        check(17, 'histórico mostra quem fez cada passo e quando', (history.match(/Gerente de demonstração \d{2}\/\d{2}\/\d{4} \d{2}:\d{2}/g) ?? []).length >= 4, history.slice(history.indexOf('Histórico', history.indexOf('Histórico') + 1)).slice(0, 400));
        await page.waitForTimeout(1500);
        const total = await stop(`${media}demo.mp4`);
        console.log(`vídeo: ${total} quadros`);
        check(20, 'ciclo inteiro pelo teclado com foco sempre visível', unseen.size === 0, unseen.size ? `sem contorno: ${[...unseen].join(' | ')}` : `${focusStops} paradas de foco, todas com contorno`);

        console.log(lostFocus.length ? `obs: o foco voltou para o começo da página depois de: ${lostFocus.join(', ')}` : 'obs: o foco nunca voltou para o começo da página');

        // Zoom de 80% (1280x960 em 1024x768): cabe a ficha inteira, do título à última parcela, sem cabeçalho cortado.
        const zoomed = await open({ viewport: { width: 1280, height: 960 }, deviceScaleFactor: 0.8 });
        await login(zoomed, managerEmail, password);
        await go(zoomed, `/festas/${cycleId}?aba=installments`);
        await zoomed.screenshot({ path: `${media}parcelas.png` });
        await zoomed.context().close();
        await page.setViewportSize({ width: 1024, height: 768 });
        await go(page, `/festas/${cycleId}?aba=contract`);
        await page.evaluate(() => window.scrollTo(0, document.querySelector('.tab').getBoundingClientRect().top + window.scrollY - 16));
        await page.screenshot({ path: `${media}contrato.png` });
        await go(page, `/festas/${cycleId}/contrato/imprimir`);
        await page.emulateMedia({ media: 'print' });
        check(15, 'contrato tem página de impressão sem menus', !(await page.locator('nav:visible, aside:visible, button:visible').count()) && /CONTRATO/.test(await page.locator('body').innerText()));
        await keep(page, 'papel-contrato', { fullPage: true });
        await page.context().close();
    });

    await scenario('plano de parcelas: centavos e meses', async () => {
        const id = await createQuote(manager, { title: 'Conta redonda', space: 'Jardim', start: day(200), from: '10:00', to: '12:00' });
        await manager.getByRole('textbox', { name: 'Preço (R$)' }).first().fill('10.000,00');
        await button(manager, 'Salvar orçamento').click();
        await settle(manager);
        await button(manager, 'Parcelas').click();
        await button(manager, 'Gerar plano').click();
        await dialog(manager).getByRole('textbox', { name: 'Sinal (R$)' }).fill('1.000,00');
        await dialog(manager).getByRole('spinbutton', { name: /Parcelas mensais/ }).fill('7');
        await dialog(manager).getByLabel(/Primeiro vencimento/).fill('2027-01-31');
        await dialog(manager).getByRole('button', { name: 'Gerar', exact: true }).click();
        await settle(manager);
        const amounts = sql(`select group_concat(amount_cents) from (select amount_cents from installments where party_id=${id} order by number)`);
        check(13, 'sinal 1.000 e 7 parcelas: 3 de 1.285,72 e 4 de 1.285,71', amounts === '100000,128572,128572,128572,128571,128571,128571,128571', amounts);
        const due = sql(`select group_concat(substr(due_date,1,10)) from (select due_date from installments where party_id=${id} order by number)`);
        check(13, 'vencimentos não pulam mês', due.startsWith('2027-01-31,2027-02-28,2027-03-31,2027-04-30'), due);

        const other = await open();
        await login(other, managerEmail, password);
        await go(other, `/festas/${id}?aba=installments`);
        const pay = async (page) => {
            await button(page, 'Registrar pagamento da parcela 1').click();
            await dialog(page).getByRole('combobox', { name: 'Forma de pagamento' }).selectOption({ label: 'Dinheiro' });
            await dialog(page).getByRole('button', { name: 'Registrar' }).click();
            await settle(page);
            return toasts(page);
        };
        await pay(manager);
        const paidAt = sql(`select paid_at || updated_at from installments where party_id=${id} and number=1`);
        const second = await pay(other);
        check(14, 'pagar duas vezes (aba velha) é recusado', /já|paga/i.test(second) && sql(`select paid_at || updated_at from installments where party_id=${id} and number=1`) === paidAt, second);
        await other.context().close();

        const attendant = await open();
        await login(attendant, attendantEmail, password);
        await go(attendant, `/festas/${id}?aba=installments`);
        check(19, 'atendente não vê desfazer pagamento', !(await attendant.getByRole('button', { name: /Desfazer/ }).count()));
        await go(manager, `/festas/${id}?aba=installments`);
        check(19, 'gerente vê desfazer pagamento', (await manager.getByRole('button', { name: /Desfazer/ }).count()) > 0);
        await go(attendant, '/festas/10');
        check(19, 'atendente não vê cancelar em festa confirmada', !(await button(attendant, 'Cancelar festa').count()));
        for (const path of ['espacos', 'pacotes', 'contrato', 'tarefas', 'usuarios']) {
            const response = await attendant.goto(`/configuracoes/${path}`);
            check(19, `atendente em /configuracoes/${path}`, response.status() === 403, `HTTP ${response.status()}`);
        }
        await attendant.context().close();
    });

    await scenario('períodos: encostado, fora da grade, meia-noite, liberar e remarcar', async () => {
        const base1 = { space: 'Jardim', start: day(120), end: day(120) };
        await createQuote(manager, { ...base1, title: 'Tarde', from: '14:00', to: '18:00' });
        const tarde = partyId(manager);
        await hold(manager);
        await createQuote(manager, { ...base1, title: 'Noite encostada', from: '18:00', to: '20:00' });
        check(2, 'período encostado passa', /reservada/i.test(await hold(manager)));
        const before = sql('select count(*) from parties');
        const odd = await createQuote(manager, { ...base1, title: 'Fora da grade', from: '18:15', to: '19:00' });
        const native = await manager.getByLabel('Hora de início').evaluate((input) => input.validationMessage).catch(() => '');
        const shown = `${native} ${await toasts(manager)} ${await main(manager)}`;
        check(2, '18:15 é recusado como horário inválido, não como conflito', odd === null && sql('select count(*) from parties') === before && !/ocupado/i.test(shown), native || shown.match(/[^.]*(meia hora|inválid)[^.]*\./i)?.[0]);

        await createQuote(manager, { title: 'Virada', space: 'Jardim', start: day(130), from: '20:00', end: day(131), to: '02:00' });
        await hold(manager);
        await createQuote(manager, { title: 'Madrugada', space: 'Jardim', start: day(131), from: '00:00', to: '01:00' });
        const madrugada = partyId(manager);
        const blocked = await hold(manager);
        check(6, 'festa das 20:00 às 02:00 bloqueia a madrugada seguinte', /ocupado por "Virada"/.test(blocked), blocked);

        await go(manager, `/festas/${tarde}`);
        await button(manager, 'Remarcar').click();
        await dialog(manager).getByLabel('Data de início').fill(day(130));
        await dialog(manager).getByLabel('Data do fim').fill(day(130));
        await dialog(manager).getByLabel('Hora de início').fill('19:00');
        await dialog(manager).getByLabel('Hora do fim').fill('22:00');
        await dialog(manager).getByRole('button', { name: 'Remarcar' }).click();
        await settle(manager);
        const reschedule = await alerts(manager);
        check(5, 'remarcar para horário ocupado mantém o antigo', /ocupado por "Virada"/.test(reschedule) && sql(`select count(*) from occupancies where party_id=${tarde}`) === '8', reschedule);
        await go(manager, `/festas/${tarde}`);
        await button(manager, 'Liberar data').click();
        if (await dialog(manager).count()) await dialog(manager).getByRole('button', { name: /Liberar/ }).click();
        await settle(manager);
        check(5, 'liberar a pré-reserva solta o período', sql(`select count(*) from occupancies where party_id=${tarde}`) === '0');
        await createQuote(manager, { ...base1, title: 'Ocupa o lugar', from: '14:00', to: '18:00' });
        const next = partyId(manager);
        check(5, 'outra festa reserva o mesmo horário em seguida', /reservada/i.test(await hold(manager)));
        await go(manager, `/festas/${next}`);
        await button(manager, 'Cancelar festa').click();
        await dialog(manager).getByRole('textbox', { name: 'Motivo' }).fill('Cliente desistiu (teste)');
        await dialog(manager).getByRole('button', { name: 'Cancelar festa' }).click();
        await settle(manager);
        check(5, 'cancelar solta o período', sql(`select count(*) from occupancies where party_id=${next}`) === '0');
        check(17, 'festa cancelada não oferece reservar', !(await button(manager, 'Reservar').count()));
        await go(manager, `/festas/${madrugada}`);
    });

    await scenario('festa de vários dias e virada de mês no calendário', async () => {
        const friday = nextFriday(60);
        await createQuote(manager, { title: 'Fim de semana inteiro', space: 'Jardim', start: day(friday), from: '18:00', end: day(friday + 2), to: '12:00' });
        await hold(manager);
        await createQuote(manager, { title: 'Virada de janeiro', space: 'Salão Principal', start: '2027-01-31', from: '20:00', end: '2027-02-01', to: '02:00' });
        await hold(manager);
        const seek = async (iso) => {
            await go(manager, '/calendario');
            const target = new Date(`${iso}T12:00`).toLocaleDateString('pt-BR', { month: 'long', year: 'numeric' });
            for (let step = 0; step < 12 && (await manager.locator('h1').innerText()).toLowerCase().replace(/^\d+\s*/, '') !== target; step++) {
                await manager.getByRole('button', { name: /Próximo mês/ }).click();
                await settle(manager);
            }
        };
        const seen = new Set();
        for (const offset of [friday, friday + 2]) {
            await seek(day(offset));
            const cells = await manager.locator('table tbody td').evaluateAll((nodes) => nodes.filter((node) => node.innerText.includes('Fim de semana inteiro')).map((node) => node.querySelector('time').getAttribute('datetime') ?? node.querySelector('time').innerText));
            cells.forEach((cell) => seen.add(cell));
        }
        check(6, 'sexta 18:00 a domingo 12:00 aparece nos três dias', seen.size === 3, [...seen].join(', '));
        for (const [iso, label] of [['2027-01-31', 'janeiro'], ['2027-02-01', 'fevereiro']]) {
            await seek(iso);
            const texts = await manager.locator('table a', { hasText: 'Virada de janeiro' }).allInnerTexts();
            check(6, `31/01 20:00 a 01/02 02:00 aparece em ${label}`, texts.length > 0, texts.join(' / ').replace(/\s+/g, ' '));
        }
    });

    await scenario('dois usuários clicam em Reservar juntos, em 10 datas', async () => {
        const attendant = await open();
        await login(attendant, attendantEmail, password);
        const outcomes = [];
        for (let round = 0; round < 10; round++) {
            const date = day(300 + round);
            const a = await createQuote(manager, { title: `Disputa ${round} A`, start: date, from: '18:00', to: '22:00' });
            const b = await createQuote(manager, { title: `Disputa ${round} B`, start: date, from: '19:00', to: '23:00' });
            await go(manager, `/festas/${a}`);
            await go(attendant, `/festas/${b}`);
            await button(manager, 'Reservar').click();
            await button(attendant, 'Reservar').click();
            await Promise.all([manager, attendant].map((page) => dialog(page).getByRole('button', { name: 'Reservar' }).click()));
            const messages = await Promise.all([answer(manager), answer(attendant)]);
            const won = messages.filter((text) => /Data reservada/.test(text)).length;
            const lost = messages.filter((text) => /Espaço ocupado por "Disputa/.test(text)).length;
            const held = sql(`select count(*) from parties where id in (${a},${b}) and status='held'`);
            outcomes.push(`${date}: ${won} reservou, ${lost} recusado${won === 1 && lost === 1 && held === '1' ? '' : ` (ERRO: ${messages.join(' / ')})`}`);
        }
        console.log(outcomes.join('\n'));
        check(3, 'em 10 datas, exatamente um dos dois usuários vence', outcomes.every((line) => line.endsWith('1 reservou, 1 recusado')));
        await attendant.context().close();
    });

    await scenario('usuário desativado cai no login', async () => {
        const secret = `Qa-${Math.random().toString(36).slice(2, 12)}9!`;
        await go(manager, '/configuracoes/usuarios');
        await manager.getByRole('textbox', { name: 'Nome' }).fill('Atendente Temporário');
        await manager.getByRole('textbox', { name: 'E-mail' }).fill('temporario@hallday.test');
        await manager.getByRole('textbox', { name: 'Senha', exact: true }).fill(secret);
        await manager.getByRole('textbox', { name: 'Repita a senha' }).fill(secret);
        await button(manager, 'Salvar usuário').click();
        await settle(manager);
        const clicks = await open();
        const livewire = await open();
        await login(clicks, 'temporario@hallday.test', secret);
        await login(livewire, 'temporario@hallday.test', secret);
        await go(livewire, '/calendario');
        check(19, 'usuário novo entra', clicks.url().endsWith('/hoje'));
        await button(manager, 'Desativar Atendente Temporário').click();
        await settle(manager);
        await clicks.getByRole('link', { name: 'Festas', exact: true }).click();
        await clicks.waitForURL(/login/).catch(() => {});
        check(19, 'desativado vai para o login no clique seguinte', clicks.url().includes('/login'), clicks.url().replace(base, ''));
        await settle(clicks);
        await keep(clicks, 'estado-desativado');
        await livewire.getByRole('button', { name: /Próximo mês/ }).click();
        await livewire.waitForURL(/login/).catch(() => {});
        check(19, 'chamada do Livewire do desativado também cai no login', livewire.url().includes('/login'), livewire.url().replace(base, ''));
        await login(clicks, 'temporario@hallday.test', secret);
        check(19, 'desativado não entra de novo', clicks.url().includes('/login'), (await main(clicks)).match(/[^.]*(credenciais|incorret|desativad|senha)[^.]*\./i)?.[0]);
        await clicks.context().close();
        await livewire.context().close();
    });

    await scenario('375 px, tema escuro e movimento reduzido', async () => {
        // O login aceita poucas tentativas por minuto: daqui em diante as telas usam a sessão do gerente.
        const storageState = await manager.context().storageState();
        const phone = await open({ viewport: { width: 375, height: 812 }, storageState });
        const paths = ['/hoje', '/calendario', '/festas', '/festas/nova', `/festas/${cycleId ?? 10}`, ...['contract', 'installments', 'tasks', 'history'].map((tab) => `/festas/10?aba=${tab}`), '/financeiro', '/tarefas', '/clientes', '/configuracoes/usuarios', '/configuracoes/pacotes', '/festas/10/orcamento/imprimir'];
        const wide = [];
        const cut = [];
        for (const path of paths) {
            await go(phone, path);
            cut.push(...await cutTexts(phone));
            if (!(await noSideScroll(phone))) wide.push(path);
        }
        check(20, '375 px sem rolagem horizontal', wide.length === 0, wide.length ? wide.join(', ') : `${paths.length} telas`);
        // A última tela da lista é a de impressão, que não tem menu.
        await go(phone, '/hoje');
        await button(phone, 'Abrir menu').click();
        await openAccount(phone);
        cut.push(...await cutTexts(phone));
        await keep(phone, 'menu-375-claro');
        await phone.context().close();

        const dark = await open({ colorScheme: 'dark', storageState });
        for (const path of ['/hoje', '/calendario', '/festas/10', '/financeiro']) {
            await go(dark, path);
            cut.push(...await cutTexts(dark));
        }
        await openAccount(dark);
        cut.push(...await cutTexts(dark));
        await keep(dark, 'menu-1440-escuro');

        const name = sql(`select name from users where email='${managerEmail}'`);
        sql(`update users set name='Maria Aparecida dos Santos Albuquerque de Vasconcellos Superlongosobrenomesemespaco' where email='${managerEmail}'`);
        const long = await open({ storageState });
        for (const width of [375, 768, 1440]) {
            await long.setViewportSize({ width, height: 900 });
            await go(long, '/hoje');
            if (width < 1024) await button(long, 'Abrir menu').click();
            await openAccount(long);
            cut.push(...await cutTexts(long));
            if (!(await noSideScroll(long))) cut.push(`rolagem lateral em ${width}`);
            await keep(long, `menu-nome-longo-${width}`);
        }
        await long.context().close();
        sql(`update users set name='${name}' where email='${managerEmail}'`);
        check(20, 'nenhum texto cortado, com o menu e a conta abertos', cut.length === 0, [...new Set(cut)].join(' | '));
        const luminance = await dark.evaluate(() => {
            const context = document.createElement('canvas').getContext('2d');
            context.fillStyle = getComputedStyle(document.body).backgroundColor;
            context.fillRect(0, 0, 1, 1);
            return context.getImageData(0, 0, 1, 1).data.slice(0, 3).reduce((sum, value) => sum + value, 0) / 3;
        });
        check(20, 'tema escuro segue o sistema', luminance < 80, `luminosidade do fundo ${Math.round(luminance)} de 255`);
        await dark.context().close();

        const running = async (reducedMotion) => {
            const page = await open({ reducedMotion, storageState });
            await go(page, '/calendario');
            await page.evaluate(() => {
                window.moved = 0;
                const watch = () => {
                    window.moved += document.getAnimations().filter((animation) => animation.effect.getComputedTiming().duration > 1).length;
                    requestAnimationFrame(watch);
                };
                watch();
            });
            await page.getByRole('button', { name: /Próximo mês/ }).click();
            await page.waitForTimeout(1200);
            const moved = await page.evaluate(() => window.moved);
            await page.context().close();
            return moved;
        };
        const [normal, reduced] = [await running('no-preference'), await running('reduce')];
        check(20, 'movimento reduzido: nenhuma animação (controle: com movimento há)', normal > 0 && reduced === 0, `quadros com animação: normal ${normal}, reduzido ${reduced}`);
    });

    await scenario('todas as telas em três larguras e dois temas (evidências)', async () => {
        const screens = {
            hoje: '/hoje', calendario: '/calendario', lista: '/festas', novo: '/festas/nova', ficha: '/festas/10',
            contrato: `/festas/${cycleId}?aba=contract`, parcelas: `/festas/${cycleId}?aba=installments`, 'tarefas-da-ficha': `/festas/${cycleId}?aba=tasks`, historico: `/festas/${cycleId}?aba=history`,
            financeiro: '/financeiro', tarefas: '/tarefas', clientes: '/clientes',
            espacos: '/configuracoes/espacos', pacotes: '/configuracoes/pacotes', 'modelo-de-contrato': '/configuracoes/contrato', 'modelos-de-tarefa': '/configuracoes/tarefas', usuarios: '/configuracoes/usuarios',
            perfil: '/conta/perfil', impressao: '/festas/10/orcamento/imprimir', 'nao-encontrada': '/nao-existe',
        };
        const wide = [];
        let opened = 0;
        const storageState = await manager.context().storageState();
        for (const colorScheme of ['light', 'dark']) {
            const theme = colorScheme === 'light' ? 'claro' : 'escuro';
            const capture = async (page, name) => {
                for (const width of [375, 768, 1440]) {
                    await page.setViewportSize({ width, height: 900 });
                    await page.waitForTimeout(150);
                    opened++;
                    if (!(await noSideScroll(page))) wide.push(`${name} ${width} ${theme}`);
                    await keep(page, `${name}-${width}-${theme}`);
                }
            };
            const stranger = await open({ colorScheme });
            await login(stranger, `ninguem-${theme}@hallday.test`, 'senha errada');
            await capture(stranger, 'login-recusado');
            await stranger.context().close();
            const page = await open({ colorScheme, storageState });
            for (const [name, path] of Object.entries(screens)) {
                await go(page, path);
                if (page.url().includes('/login')) throw new Error('a sessão do gerente caiu');
                await capture(page, name);
            }
            await page.context().close();
        }
        check(20, 'nenhuma tela com rolagem lateral em 375, 768 e 1440, claro e escuro', wide.length === 0, wide.length ? wide.join(', ') : `${opened} prints`);
    });

    await scenario('banco sozinho e integridade', async () => {
        let refused = '';
        try {
            sql('insert into occupancies (space_id, party_id, slot) select space_id, party_id, slot from occupancies limit 1');
        } catch (error) {
            refused = String(error.stderr).trim();
        }
        check(4, 'INSERT direto repetido falha pelo índice único', /UNIQUE constraint failed: occupancies.space_id, occupancies.slot/.test(refused), refused);
        const columns = sql("select m.name || '.' || p.name from sqlite_master m, pragma_table_info(m.name) p where m.type='table' and p.name like '%\\_cents' escape '\\'").split('\n');
        const broken = columns.filter((column) => sql(`select count(*) from ${column.split('.')[0]} where typeof(${column.split('.')[1]}) not in ('integer','null')`) !== '0');
        check(12, 'colunas *_cents só com inteiros', broken.length === 0, columns.join(', '));
        const output = artisan('app:check-integrity').trim();
        check(7, 'app:check-integrity depois de tudo', /Tudo certo/.test(output), output);
    });

    await scenario('cópia e restauração do banco pelos blocos do README', async () => {
        const count = () => sql('select count(*) from parties');
        const before = count();
        execFileSync('sh', ['-ec', readmeBlock('Cópia do banco')], { cwd: app });
        await createQuote(manager, { title: 'Festa depois da cópia', space: 'Jardim', start: day(250), from: '10:00', to: '12:00' });
        await hold(manager);
        check(1, 'festa nova gravada depois da cópia', Number(count()) === Number(before) + 1, `${before} -> ${count()}`);
        await stopServer();
        execFileSync('sh', ['-ec', readmeBlock('Restaurar o banco')], { cwd: app });
        await startServer();
        const after = await open();
        await login(after, managerEmail, password);
        await go(after, '/festas');
        const found = async (title) => {
            await after.getByRole('searchbox').fill(title);
            await after.waitForTimeout(800);
            return after.locator('main li', { hasText: title }).count();
        };
        const [newer, older] = [await found('Festa depois da cópia'), await found('Formatura Horizonte')];
        check(1, 'restauração: a festa nova sumiu e as antigas voltaram', newer === 0 && older === 1 && count() === before, `busca na tela: nova ${newer}, antiga ${older}; ${count()} festas no banco, ${before} na cópia`);
        await go(after, '/calendario');
        check(1, 'restauração: calendário abre', await after.getByRole('table', { name: /Festas de/ }).isVisible());
        const output = artisan('app:check-integrity').trim();
        check(1, 'restauração: app:check-integrity sai com 0', /Tudo certo/.test(output), output);
        await after.context().close();
    });
    await scenario('página do projeto aberta do disco', async () => {
        const problems = [];
        for (const colorScheme of ['light', 'dark']) {
            for (const width of [375, 768, 1440]) {
                const page = await open({ viewport: { width, height: 900 }, colorScheme });
                await page.goto(new URL('../site/index.html', import.meta.url).href);
                const state = await page.evaluate(async () => {
                    for (const image of document.images) {
                        image.loading = 'eager';
                        await image.decode().catch(() => {});
                    }
                    // As orelhas escondem duas folhas; só a escolhida ocupa a tela.
                    const halls = [];
                    for (const input of document.querySelectorAll('.halls input')) {
                        input.click();
                        halls.push([...document.querySelectorAll('.days picture')].filter((picture) => picture.checkVisibility()).length);
                    }
                    document.querySelector('.halls input').click();
                    const video = document.querySelector('video');
                    video.preload = 'auto';
                    video.load();
                    await new Promise((resolve) => {
                        video.addEventListener('canplaythrough', resolve, { once: true });
                        setTimeout(resolve, 5000);
                    });
                    return {
                        images: document.images.length,
                        broken: [...document.images].filter((image) => !image.naturalWidth).map((image) => image.getAttribute('src')),
                        halls: halls.join(),
                        duration: video.duration || 0,
                        sideScroll: document.documentElement.scrollWidth > window.innerWidth,
                    };
                });
                if (state.broken.length || state.halls !== '1,1,1' || !state.duration || state.sideScroll) problems.push(`${width} ${colorScheme}: ${JSON.stringify(state)}`);
                if (width === 1440 && colorScheme === 'light') console.log(`${state.images} imagens, vídeo de ${state.duration.toFixed(1)} s`);
                await keep(page, `pagina-${width}-${colorScheme === 'light' ? 'claro' : 'escuro'}`, { fullPage: true });
                await page.context().close();
            }
        }
        check(22, 'site/ abre do disco com as imagens e o vídeo, sem rolagem lateral, em 375, 768 e 1440, claro e escuro', problems.length === 0, problems.join(' | '));
    });

    // O 403 das telas de configuração e o 404 do endereço inventado são provocados pelo próprio roteiro.
    const unexpected = [...consoleErrors].filter((line) => !/configuracoes.*403|nao-existe.*404/.test(line));
    check(20, 'nenhum erro no console do navegador', unexpected.length === 0, unexpected.join(' | '));
} finally {
    await browser?.close();
    await stopServer();
    rmSync(frames, { recursive: true, force: true });
}

const failed = results.filter((result) => !result.ok);
console.log(`\n${results.length - failed.length} de ${results.length} conferências passaram.`);
failed.forEach((result) => console.log(`FALHA [${result.criterion}] ${result.name}`));
process.exit(failed.length ? 1 : 0);
