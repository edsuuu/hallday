// Todas as telas do sistema e a página de site/, em sete larguras, nos dois temas, com e sem movimento reduzido.
// SITE_URL=<endereço> confere a página publicada no lugar dos arquivos de site/.
// PRINTS=<pasta> grava também cada tela em 320, 375, 768 e 1440 px.
import { pathToFileURL } from 'node:url';
import { test as base, expect } from '@playwright/test';
import { audit, settle } from './audit.js';

const EMPTY = 'http://127.0.0.1:4631';
const SITE = process.env.SITE_URL ?? pathToFileURL(`${import.meta.dirname}/../../site/index.html`).href;
const PASSWORD = 'senha-de-teste';
const DEVICES = {
    celular: { hasTouch: true, sizes: [[320, 568], [375, 667], [768, 1024]] },
    computador: { hasTouch: false, sizes: [[1024, 768], [1280, 800], [1440, 900], [1920, 1080]] },
};
const MODES = [['light', 'no-preference'], ['dark', 'reduce'], ['light', 'reduce'], ['dark', 'no-preference']];

const button = (page, name) => page.getByRole('button', { name, exact: typeof name === 'string' });
const openDialog = async (page, name, title) => {
    await button(page, name).first().click();
    await expect(page.locator('dialog[open]').getByRole('heading', { name: title })).toBeVisible();
};
// Envia sem a validação do navegador, para as mensagens de erro do servidor aparecerem.
const submitInvalid = async (page, name, scope = page) => {
    await scope.locator('form', { has: page.getByRole('button', { name, exact: true }) }).evaluate((form) => (form.noValidate = true));
    await scope.getByRole('button', { name, exact: true }).click();
    await expect(scope.locator('.field-error, [role=alert]').first()).toBeVisible();
};
const fill = async (page, fields) => {
    for (const [label, value] of Object.entries(fields)) {
        await page.getByLabel(label).last().fill(value);
    }
};
const enter = async (page, email, password = PASSWORD) => {
    await page.goto('/login');
    await fill(page, { 'E-mail': email });
    await page.getByRole('textbox', { name: 'Senha' }).fill(password);
    await button(page, 'Entrar').click();
};

const openAccount = async (page) => {
    await button(page, /^Conta de/).click();
    await expect(page.getByRole('link', { name: 'Minha conta' })).toBeVisible();
};

const dayFromToday = (days) => new Date(Date.now() + days * 86_400_000).toLocaleDateString('en-CA', { timeZone: 'America/Sao_Paulo' });

const FULL = '/festas/15';
const HELD = '/festas/1';
const DONE = '/festas/5';

// Nome da tela: [endereço, o que fazer nela, opções]. `user: null` abre sem sessão.
const screens = {
    'login': ['/login', null, { user: null }],
    'login recusado': ['/login', async (page) => {
        await enter(page, 'ninguem@hallday.test');
        await expect(page.locator('.field-error')).toBeVisible();
    }, { user: null }],
    'login desativado': ['/login?desativado=1', null, { user: null }],
    'código de dois fatores': ['/login', async (page) => {
        await enter(page, 'fatores@hallday.test');
        await expect(page.getByRole('heading', { name: 'Código de acesso' })).toBeVisible();
    }, { user: null }],
    'confirmar senha': ['/user/confirm-password'],
    'não encontrada': ['/nao-existe', null, { status: 404 }],
    'sem permissão': ['/configuracoes/espacos', null, { user: 'atendente', status: 403 }],

    'hoje': ['/hoje'],
    'hoje vazio': [`${EMPTY}/hoje`],
    'conta aberta': ['/hoje', (page) => openAccount(page), { user: 'atendente', scope: '.index-menu:has([data-test=logout-button])' }],
    'configurações abertas': ['/configuracoes/usuarios', async (page) => {
        await button(page, 'Configurações').click();
        await expect(page.getByRole('link', { name: 'Modelo de contrato' })).toBeVisible();
    }, { scope: '.index-menu' }],
    'calendário': ['/calendario'],
    'calendário vazio': [`${EMPTY}/calendario`],
    'calendário de um espaço': ['/calendario', async (page) => {
        await page.getByLabel('Espaço no calendário').selectOption('Jardim');
        await expect(page.getByText(/no mês, Jardim|Nenhuma festa em .*, Jardim/)).toBeVisible();
        const month = await page.locator('h1').textContent();
        await button(page, /Próximo mês/).click();
        await expect(page.locator('h1')).not.toHaveText(month);
    }],

    // O dia 2 dias depois de hoje tem nove festas; o 400º dia, nenhuma.
    'dia cheio': [`/calendario?dia=${dayFromToday(2)}`],
    'dia livre': [`/calendario?dia=${dayFromToday(400)}`],

    // Janeiro e outubro têm os vizinhos de nome mais largo: "dezembro" e "fevereiro", "setembro" e "novembro".
    'calendário de janeiro': ['/calendario?mes=2027-01'],
    'calendário de outubro': ['/calendario?mes=2027-10'],

    'festas': ['/festas'],
    'festas sem resultado': ['/festas', async (page) => {
        await page.getByRole('searchbox').fill('não existe');
        await expect(page.getByText('Nenhuma festa encontrada.')).toBeVisible();
    }],
    'novo orçamento': ['/festas/nova'],
    'novo orçamento com erros': ['/festas/nova', async (page) => {
        await page.getByLabel('Cadastrar cliente novo').check();
        await expect(page.getByLabel('Nome do cliente')).toBeVisible();
        await submitInvalid(page, 'Criar orçamento');
    }],

    'orçamento': ['/festas/4'],
    // O primeiro preço é o maior que o sistema aceita.
    'orçamento cheio': [FULL, (page) => page.getByLabel('Preço (R$)').first().fill('999.999.999,99')],
    'orçamento com erros': [FULL, async (page) => {
        await page.getByLabel('Descrição').first().fill('');
        await page.getByLabel('Título').fill('');
        await submitInvalid(page, 'Salvar orçamento');
    }],
    'itens fechados': [DONE],
    'festa cancelada': ['/festas/16'],
    'conflito': ['/festas/4', async (page) => {
        await openDialog(page, 'Reservar', 'Reservar a data');
        await page.locator('dialog[open]').getByRole('button', { name: 'Reservar' }).click();
        await expect(page.getByText(/Espaço ocupado por/)).toBeVisible();
        await expect(page.locator('dialog[open]')).toHaveCount(0);
    }],
    'reservar': ['/festas/4', (page) => openDialog(page, 'Reservar', 'Reservar a data')],
    'liberar': [HELD, (page) => openDialog(page, 'Liberar data', 'Liberar a data?')],
    'remarcar': [FULL, (page) => openDialog(page, 'Remarcar', 'Remarcar')],
    'remarcar com erro': [HELD, async (page) => {
        await openDialog(page, 'Remarcar', 'Remarcar');
        await fill(page, { 'Data do fim': '2020-01-01' });
        await submitInvalid(page, 'Remarcar', page.locator('dialog[open]'));
    }],
    'cancelar': [HELD, (page) => openDialog(page, 'Cancelar festa', 'Cancelar a festa?')],
    'realizar': ['/festas/10', (page) => openDialog(page, 'Marcar como realizada', 'Marcar como realizada?')],
    'contrato': [`${FULL}?aba=contract`],
    'contrato assinado': [`${DONE}?aba=contract`],
    'sem contrato': ['/festas/4?aba=contract'],
    'assinatura': [`${HELD}?aba=contract`, (page) => openDialog(page, 'Registrar assinatura', 'Registrar assinatura')],
    'parcelas': [`${FULL}?aba=installments`],
    'sem parcelas': ['/festas/4?aba=installments'],
    'gerar plano': [`${FULL}?aba=installments`, (page) => openDialog(page, 'Gerar plano', 'Gerar plano de parcelas')],
    'gerar plano com erro': [`${FULL}?aba=installments`, async (page) => {
        await openDialog(page, 'Gerar plano', 'Gerar plano de parcelas');
        await fill(page, { 'Parcelas mensais, fora o sinal': '99' });
        await submitInvalid(page, 'Gerar', page.locator('dialog[open]'));
    }],
    'pagar parcela': [`${FULL}?aba=installments`, (page) => openDialog(page, /^Registrar pagamento da parcela/, 'Registrar pagamento')],
    'editar parcela': [`${FULL}?aba=installments`, (page) => openDialog(page, /^Editar parcela/, 'Editar parcela')],
    'desfazer pagamento': [`${FULL}?aba=installments`, (page) => openDialog(page, /^Desfazer pagamento/, 'Desfazer o pagamento?')],
    'tarefas da festa': [`${FULL}?aba=tasks`],
    'festa sem tarefas': ['/festas/4?aba=tasks'],
    'histórico': [`${DONE}?aba=history`],
    'histórico da cancelada': ['/festas/16?aba=history'],
    'orçamento impresso': [`${FULL}/orcamento/imprimir`],
    'contrato impresso': [`${FULL}/contrato/imprimir`],

    'financeiro': ['/financeiro'],
    'financeiro atrasadas': ['/financeiro', async (page) => {
        await button(page, /Atrasadas/).click();
        await expect(button(page, /Atrasadas/)).toHaveAttribute('aria-pressed', 'true');
        await expect(page.locator('main .text-danger').first()).toBeVisible();
    }],
    'financeiro vazio': [`${EMPTY}/financeiro`],
    'tarefas': ['/tarefas'],
    'tarefas vazio': [`${EMPTY}/tarefas`],
    'clientes': ['/clientes'],
    'clientes editando': ['/clientes', async (page) => {
        await button(page, /^Editar Associação/).click();
        await expect(page.getByRole('heading', { name: 'Editar cliente' })).toBeVisible();
        await page.getByLabel('Nome', { exact: true }).fill('');
        await submitInvalid(page, 'Salvar cliente');
    }],
    'clientes vazio': [`${EMPTY}/clientes`],

    'espaços': ['/configuracoes/espacos', async (page) => {
        await button(page, /^Editar Terraço/).click();
        await expect(page.getByRole('heading', { name: 'Editar espaço' })).toBeVisible();
    }],
    'espaços vazio': [`${EMPTY}/configuracoes/espacos`, (page) => submitInvalid(page, 'Salvar espaço')],
    'pacotes': ['/configuracoes/pacotes'],
    'pacotes vazio': [`${EMPTY}/configuracoes/pacotes`],
    'modelo de contrato': ['/configuracoes/contrato'],
    'modelos de tarefa': ['/configuracoes/tarefas'],
    'modelos de tarefa vazio': [`${EMPTY}/configuracoes/tarefas`],
    'usuários': ['/configuracoes/usuarios'],
    'usuários com erros': ['/configuracoes/usuarios', (page) => submitInvalid(page, 'Salvar usuário')],
    'nova senha': ['/configuracoes/usuarios', (page) => openDialog(page, /^Definir nova senha de Maria/, 'Definir nova senha')],
    'perfil': ['/conta/perfil'],
    'perfil com erros': ['/conta/perfil', async (page) => {
        await page.getByLabel('Nome', { exact: true }).fill('');
        await submitInvalid(page, 'Salvar');
    }],
    'aparência': ['/conta/aparencia'],
    'segurança': ['/conta/seguranca', async (page) => {
        await confirmPassword(page);
        await submitInvalid(page, 'Salvar');
    }],
    'ligar dois fatores': ['/conta/seguranca', async (page) => {
        await confirmPassword(page);
        await button(page, 'Ligar duas etapas').click();
        await expect(page.locator('dialog[open] svg[width]').first()).toBeVisible();
    }],
    'confirmar dois fatores': ['/conta/seguranca', async (page) => {
        await confirmPassword(page);
        await button(page, 'Ligar duas etapas').click();
        await expect(page.locator('dialog[open] svg[width]').first()).toBeVisible();
        await page.locator('dialog[open] .btn-primary').click();
        await expect(page.getByLabel('Código do aplicativo')).toBeVisible();
    }],
    'dois fatores ligado': ['/login', async (page, info) => {
        await enter(page, 'fatores@hallday.test');
        await button(page, /código de recuperação/).click();
        const code = ['chromium', 'firefox', 'webkit'].indexOf(info.project.name) * 2 + Number(info.titlePath.includes('computador'));
        await page.getByLabel('Código de recuperação').fill(`codigo-teste-${code}`);
        await button(page, 'Continuar').click();
        await page.waitForURL('**/hoje');
        await page.goto('/conta/seguranca');
        await confirmPassword(page);
        await button(page, /Ver códigos/).click();
        await expect(page.getByRole('list', { name: /ódigos/ })).toBeVisible();
    }, { user: null }],

    'página': [SITE, null, { user: null }],
    // No celular a ficha toma o lugar do mês; no computador os dois ficam lado a lado.
    'página com um dia cheio': [SITE, async (page) => {
        await page.getByRole('link', { name: /^26 de dezembro/ }).click();
        const party = page.locator('#dia-26 [data-party="Encontro da família"]');
        await button(party, /Marcar outra festa/).click();
        await expect(party.getByText('Espaço ocupado por "Encontro da família", de 25/12 18:00 a 27/12 12:00.')).toBeVisible();
    }, { user: null }],
    'página com um dia livre': [SITE, async (page) => {
        await page.getByRole('link', { name: /^8 de dezembro/ }).click();
        await expect(page.getByText('Nenhuma festa nem orçamento.')).toBeVisible();
    }, { user: null }],
    'página com recusa': [SITE, async (page) => {
        await button(page, 'Reservar 15 anos do Caio').click();
        await button(page, 'Reservar Casamento da Marina').click();
        await expect(page.getByText(/Espaço ocupado por "15 anos do Caio"/)).toBeVisible();
    }, { user: null }],
    'página com os três juntos': [SITE, async (page) => {
        await button(page, 'Os três clicam juntos').click();
        await expect(page.getByText(/Ficou no livro/)).toBeVisible();
    }, { user: null }],
    'página sem JavaScript': [SITE, null, { user: null, javaScriptEnabled: false }],
};

// A sessão é a mesma em várias telas: a senha só é pedida na primeira.
const confirmPassword = async (page) => {
    if (!page.url().includes('/confirm-password')) {
        return;
    }

    await page.getByRole('textbox', { name: 'Senha' }).fill(PASSWORD);
    await button(page, 'Confirmar').click();
    await page.waitForURL('**/conta/seguranca');
};

const test = base.extend({
    // Uma sessão por usuário e por processo, aproveitada em todas as telas.
    sessions: [async ({ browser }, use) => {
        const states = {};

        for (const user of ['gerente', 'atendente']) {
            const page = await browser.newPage({ baseURL: 'http://127.0.0.1:4630' });
            await enter(page, `${user}@hallday.test`);
            await page.waitForURL('**/hoje');
            states[user] = await page.context().storageState();
            await page.close();
        }

        await use(states);
    }, { scope: 'worker' }],
    // Página com vigia: erro de JavaScript, erro no console e arquivo que não chegou.
    openPage: async ({ browser, sessions, baseURL }, use) => {
        const opened = [];

        await use(async ({ user = 'gerente', status = 200, ...options } = {}) => {
            const context = await browser.newContext({ baseURL, locale: 'pt-BR', timezoneId: 'America/Sao_Paulo', storageState: sessions[user], ...options });
            const page = await context.newPage();
            const errors = [];
            opened.push(context);
            page.on('pageerror', (error) => errors.push(`erro de JavaScript: ${error.message}`));
            page.on('console', (message) => message.type() === 'error' && !(status !== 200 && message.text().includes(status)) && errors.push(`erro no console: ${message.text()}`));
            page.on('response', (response) => response.status() >= 400 && response.status() !== status && errors.push(`HTTP ${response.status()}: ${response.url()}`));

            return { page, errors };
        });

        await Promise.all(opened.map((context) => context.close()));
    },
});

for (const [device, { hasTouch, sizes }] of Object.entries(DEVICES)) {
    test.describe(device, () => {
        for (const [name, [path, prepare, { user, status = 200, device: only = device, scope = 'body', javaScriptEnabled = true } = {}]] of Object.entries(screens)) {
            if (only !== device) {
                continue;
            }

            test(name, async ({ openPage }, info) => {
                const { page, errors } = await openPage({ user, status, hasTouch, javaScriptEnabled, viewport: { width: sizes[0][0], height: sizes[0][1] } });
                const problems = [];
                const response = await page.goto(path);
                expect(response?.status() || 200).toBe(status);
                await prepare?.(page, info);

                for (const [width, height] of sizes) {
                    await page.setViewportSize({ width, height });

                    for (const [colorScheme, reducedMotion] of MODES) {
                        await page.emulateMedia({ colorScheme, reducedMotion });

                        // Sem JavaScript, a página não tem relógio para esperar.
                        if (javaScriptEnabled) {
                            await page.evaluate(settle);
                        }

                        // Largura ou tema novo pode trocar o arquivo da imagem: a conferência se repete enquanto ele não chega.
                        let found;
                        await expect.poll(async () => {
                            found = await page.evaluate(audit, scope);

                            return found.filter((problem) => problem.startsWith('imagem quebrada'));
                        }, `${width} px, ${colorScheme}`).toEqual([]);
                        problems.push(...found.map((problem) => `${width} px, ${colorScheme}, ${reducedMotion}: ${problem}`));

                        if (process.env.PRINTS && info.project.name === 'chromium' && [320, 375, 768, 1440].includes(width) && (colorScheme === 'light') === (reducedMotion !== 'reduce')) {
                            const layered = await page.locator('dialog[open]').count() > 0 || scope !== 'body';
                            await page.screenshot({ path: `${process.env.PRINTS}/${name.replaceAll(' ', '-')}-${width}-${colorScheme}.png`, fullPage: !layered });
                        }
                    }
                }

                expect([...problems, ...errors]).toEqual([]);
            });
        }
    });
}

// A conferência só vale se reprovar: cada estrago entra na página publicada e precisa sair no relatório.
const breakages = [
    ['rolagem lateral', { css: '.race { width: 120vw }' }],
    ['texto fora da tela', { css: '.lead { translate: 60vw }' }],
    ['texto cortado', { css: '.verdict { height: 0.5em; min-height: 0; overflow: hidden }' }],
    ['texto sobreposto', { css: '.intro { margin-top: -3rem !important }' }],
    ['texto encosta', { css: '.verdict { min-height: 0; margin-bottom: 0 }' }],
    ['contraste', { css: '.lead { color: #999 }' }],
    ['alvo de', { css: '.btn { min-height: 0; padding-block: 0; line-height: 1 }' }],
    ['alvo de', { css: '.btn { min-height: 2.5rem !important }' }],
    ['festa sem nome', { css: '.month-day .entry-title { display: none !important }', width: 1280 }],
    ['fora do alcance', { css: '.index { position: fixed; inset: 0; z-index: 9 }' }],
    ['fora do alcance', { css: '.btn { position: fixed; top: 110vh }' }],
    ['passa da caixa', { html: '<span style="display: flex; width: 9rem"><button style="flex: none; width: 9.2rem">Fevereiro</button></span>' }],
    ['imagem quebrada', { html: '<img src="media/nao-existe.png" alt="">' }],
    ['campo corta', { html: '<input placeholder="Buscar por título ou cliente" style="width: 6rem">' }],
    ['campo corta', { html: '<input inputmode="decimal" value="1.234.567,89" style="width: 4rem">' }],
    ['campo encosta', { html: '<span style="display: flex"><input style="width: 6rem"><input style="width: 6rem"></span>' }],
    ['aba ativa', { html: '<span class="tabs"><a href="#perfil">Perfil</a></span>' }],
];

test('a conferência reprova página quebrada', async ({ openPage }) => {
    const { page } = await openPage({ user: null, hasTouch: true, viewport: { width: 375, height: 667 } });

    for (const [problem, { css, html, width = 375 }] of breakages) {
        await page.setViewportSize({ width, height: 667 });
        await page.goto(SITE);

        if (css) {
            await page.addStyleTag({ content: css });
        } else {
            await page.locator('.lead').first().evaluate((lead, content) => (lead.innerHTML = content), html);
        }

        await page.evaluate(settle);
        expect((await page.evaluate(audit, 'body')).filter((line) => line.startsWith(problem)), `${problem}: ${css ?? html}`).not.toEqual([]);
    }
});

// De pé, a aba ativa cobre a capa e começa na borda da folha, sem invadir a vizinha nem perder a borda de cima.
test('abas de índice encostam na folha', async ({ openPage }) => {
    const { page } = await openPage();

    for (const [width, height] of DEVICES.computador.sizes) {
        await page.setViewportSize({ width, height });

        for (const path of ['/financeiro', '/configuracoes/usuarios', `${SITE}#ciclo`]) {
            // Trocar só a âncora não abriria a página de novo.
            await page.goto('about:blank');
            await page.goto(path);
            await expect(page.locator('.index-tab:is([aria-current], .is-active), .index [aria-current]')).toHaveCount(1);
            const tabs = await page.evaluate(() => {
                const sheet = document.querySelector('.page-right, #ciclo > .page:last-child');
                const edge = sheet.getBoundingClientRect().right - parseFloat(getComputedStyle(sheet).borderRightWidth);

                return [...document.querySelectorAll('.index a, .index-tab')].map((tab) => {
                    const { left, top, bottom } = tab.getBoundingClientRect();
                    const active = tab.matches('[aria-current], .is-active');

                    return { left: left - edge, top, bottom, active, border: getComputedStyle(tab).borderTopWidth, over: tab.contains(document.elementFromPoint(edge + 4, (top + bottom) / 2)) };
                });
            });

            tabs.forEach((tab, index) => {
                const label = `${path}, ${width} px, aba ${index + 1}`;
                expect(tab.left, label).toBeCloseTo(tab.active ? 0 : 8, 0);
                expect(tab.over, label).toBe(tab.active);
                expect(tab.border, label).toBe('1px');
                expect(tab.top - (tabs[index - 1]?.bottom ?? -Infinity), label).toBeGreaterThanOrEqual(3.5);
            });
        }
    }
});

test('o mês e a legenda da página cabem na primeira dobra', async ({ openPage }) => {
    const { page } = await openPage();

    for (const [width, height] of [[1280, 800], [1440, 900]]) {
        await page.setViewportSize({ width, height });
        await page.goto(SITE);
        const legend = await page.locator('.legend').boundingBox();
        expect(legend.y + legend.height, `${width} px`).toBeLessThanOrEqual(height - 8);
    }
});

// A tela estreita põe as abas no alto: elas também vêm primeiro para o teclado.
test('ordem do teclado segue a tela', async ({ openPage }) => {
    const { page } = await openPage({ viewport: { width: 720, height: 450 } });
    await page.goto('/financeiro');
    const controls = page.locator('main').locator('a, button').locator('visible=true');
    const tops = await controls.evaluateAll((nodes) => nodes.map((node) => node.getBoundingClientRect().top));
    await expect(controls.first()).toHaveText('Hoje');
    expect(tops.slice(0, 8).every((top) => top < tops[8]), tops.join()).toBe(true);
});

// Um dia só recebe o Tab, e as setas andam pelos outros. Abrir um dia no celular mostra a ficha, e a volta devolve o foco.
test('teclado no mês do painel e da página', async ({ openPage }) => {
    const { page } = await openPage({ viewport: { width: 1440, height: 900 } });

    for (const path of ['/calendario?dia=2026-12-12', SITE]) {
        await page.goto(path);
        await expect(page.locator('.day-link[tabindex="0"], .day-link:not([tabindex])')).toHaveCount(1);
        await page.locator('.day-link[aria-current]').focus();
        await page.keyboard.press('ArrowDown');
        await page.keyboard.press('ArrowRight');
        await expect(page.getByRole('link', { name: /^20 de dezembro/ })).toBeFocused();
        await page.keyboard.press('Enter');
        await expect(page.locator('.folio:visible')).toHaveText('20');
        await expect(page.locator('.day-link[aria-current]')).toHaveAccessibleName(/^20 de dezembro/);
    }

    // Link copiado ou aberto em outra aba: abre o dia do endereço, e o clique seguinte troca de dia.
    for (const day of ['26', '8']) {
        await page.goto('about:blank');
        await page.goto(`${SITE}#dia-${day}`);
        await expect(page.locator('.folio:visible')).toHaveText(day);
        await expect(page.locator('.day-link[aria-current]')).toHaveAccessibleName(new RegExp(`^${day} de dezembro`));
        await page.getByRole('link', { name: /^20 de dezembro/ }).click();
        await expect(page.locator('.folio:visible')).toHaveText('20');
    }

    await page.setViewportSize({ width: 375, height: 667 });
    await expect(page.locator('.month-table')).toBeHidden();
    await button(page, 'Voltar ao mês').click();
    await expect(page.getByRole('link', { name: /^20 de dezembro/ })).toBeFocused();
});

for (const [name, path, act] of [
    ['calendário', '/calendario', (page) => button(page, /Próximo mês/).click()],
    ['página', SITE, (page) => page.getByRole('link', { name: /^26 de dezembro/ }).click()],
]) {
    test(`movimento reduzido: ${name}`, async ({ openPage }) => {
        for (const reducedMotion of ['no-preference', 'reduce']) {
            const { page } = await openPage({ reducedMotion });
            await page.goto(path);
            await page.evaluate(() => {
                window.moved = 0;
                const watch = () => {
                    window.moved += document.getAnimations().filter((animation) => animation.effect.getComputedTiming().duration > 1).length;
                    requestAnimationFrame(watch);
                };
                watch();
            });
            await act(page);
            await page.waitForTimeout(1000);
            expect(await page.evaluate(() => window.moved > 0), reducedMotion).toBe(reducedMotion === 'no-preference');
        }
    });
}
