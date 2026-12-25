// Espera a tela assentar: o Livewire tirar o esmaecido de carregando, que sai depois do texto novo,
// dois quadros para a troca de tema e de largura valer, e as imagens visíveis carregadas.
export const settle = async () => {
    const isLoading = () => [...document.querySelectorAll('[wire\\:loading\\.class]')].some((node) => node.classList.contains(node.getAttribute('wire:loading.class').split(' ')[0]));

    while (isLoading()) {
        await new Promise(requestAnimationFrame);
    }

    await new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve)));

    for (const image of document.images) {
        if (image.checkVisibility()) {
            image.loading = 'eager';
            await image.decode().catch(() => {});
        }
    }
};

// Roda dentro da página e devolve os defeitos da tela aberta, um por linha.
// `scope` limita a conferência ao que está por cima (menu, conta); com diálogo aberto, vale o diálogo.
export const audit = (scope) => {
    const root = [...document.querySelectorAll('dialog[open]')].at(-1) ?? document.querySelector(scope);
    const width = document.documentElement.clientWidth;
    const problems = new Set();
    const styles = new Map();
    const style = (node) => styles.get(node) ?? styles.set(node, getComputedStyle(node)).get(node);
    const path = (node, last = document.documentElement) => {
        const nodes = [];

        for (let step = node; step && step !== last; step = step.parentElement) {
            nodes.push(step);
        }

        return nodes;
    };
    const name = (node) => {
        const text = (node.getAttribute('aria-label') ?? node.textContent ?? '').trim().replace(/\s+/g, ' ').slice(0, 50);

        return `<${node.tagName.toLowerCase()}${node.classList[0] ? `.${node.classList[0]}` : ''}> "${text || node.getAttribute('name') || node.getAttribute('src') || ''}"`;
    };
    const seen = (node) => node.checkVisibility({ visibilityProperty: true, opacityProperty: true })
        // Só para leitor de tela, ou o atalho que aparece ao receber o foco.
        && !path(node).some((step) => style(step).clipPath === 'inset(50%)' || step.matches('.skip-link:not(:focus)'));

    // Anima até o fim: a conferência é da tela parada.
    for (const animation of document.getAnimations()) {
        try {
            animation.finish();
        } catch {
            animation.cancel();
        }
    }

    for (const image of root.querySelectorAll('img')) {
        if (image.checkVisibility() && !image.naturalWidth) {
            problems.add(`imagem quebrada: ${image.currentSrc}`);
        }
    }

    if (document.documentElement.scrollWidth > width) {
        problems.add(`rolagem lateral: ${document.documentElement.scrollWidth} px em ${width}`);
    }

    // Texto: cada linha desenhada, com a altura das letras e não a da caixa da fonte.
    const layer = (node) => path(node).find((step) => ['fixed', 'sticky'].includes(style(step).position) || (style(step).position === 'absolute' && style(step).zIndex !== 'auto'));
    const lines = [];
    const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);

    while (walker.nextNode()) {
        const node = walker.currentNode;
        const parent = node.parentElement;

        if (!node.data.trim() || parent.closest('script, style, template, select, textarea, video') || !seen(parent)) {
            continue;
        }

        // Título em duas linhas no quadrado do dia: o que passa do corte não é desenhado, e o nome inteiro está na página do dia.
        const clamp = path(parent).find((step) => !['none', '', undefined].includes(style(step).webkitLineClamp));
        const floor = clamp ? clamp.getBoundingClientRect().bottom - 2 : Infinity;
        const range = document.createRange();
        range.selectNodeContents(node);

        for (const rect of range.getClientRects()) {
            const trim = Math.max(0, (rect.height - 0.8 * parseFloat(style(parent).fontSize)) / 2);

            if (rect.width > 1 && rect.bottom - trim <= floor) {
                lines.push({ node, parent, layer: layer(parent), left: rect.left, right: rect.right, top: rect.top + trim, bottom: rect.bottom - trim });
            }
        }
    }

    for (const line of lines) {
        if (line.left < -1 || line.right > width + 1) {
            problems.add(`texto fora da tela: ${name(line.parent)}`);
        }

        // O diálogo aberto sai da página que rola.
        for (const box of path(line.parent, root.matches('dialog') ? root.parentElement : document.body)) {
            const { overflowX, overflowY } = style(box);

            if (overflowX === 'visible' && overflowY === 'visible') {
                continue;
            }

            const rect = box.getBoundingClientRect();
            const [left, top] = [rect.left + box.clientLeft, rect.top + box.clientTop];
            const cutSide = overflowX !== 'visible' && (line.left < left - 1 || line.right > left + box.clientWidth + 1);
            const cutBelow = ['hidden', 'clip'].includes(overflowY) && (line.top < top - 1 || line.bottom > top + box.clientHeight + 1);

            if (cutSide || cutBelow) {
                problems.add(`texto cortado: ${name(line.parent)}`);
            }
        }
    }

    // Texto sobre texto, na mesma camada. Menu e aviso cobrem a página de propósito.
    lines.sort((one, other) => one.top - other.top);
    lines.forEach((line, index) => {
        for (let next = index + 1; next < lines.length && lines[next].top < line.bottom - 1; next++) {
            const other = lines[next];

            if (line.node !== other.node && line.layer === other.layer && Math.min(line.right, other.right) - Math.max(line.left, other.left) > 1) {
                problems.add(`texto sobreposto: ${name(line.parent)} e ${name(other.parent)}`);
            }
        }
    });

    // Texto encostado (menos de 4 px ao lado, 8 px acima ou abaixo) em botão, campo, imagem ou caixa com as quatro bordas.
    const bordered = (node) => ['Top', 'Right', 'Bottom', 'Left'].every((side) => parseFloat(style(node)[`border${side}Width`]) > 0 && style(node)[`border${side}Style`] !== 'none');

    for (const box of root.querySelectorAll('*')) {
        if (box.closest('svg') || !(box.matches('button, .btn, input, select, textarea, img, video') || bordered(box)) || !seen(box)) {
            continue;
        }

        const rect = box.getBoundingClientRect();
        const near = lines.find((line) => line.top < rect.bottom + 8 && line.bottom > rect.top - 8 && line.left < rect.right + 4 && line.right > rect.left - 4
            && line.layer === layer(box) && !box.contains(line.parent));

        if (near) {
            problems.add(`texto encosta: ${name(near.parent)} em ${name(box)}`);
        }
    }

    // Campo colado no vizinho: na mesma linha, precisam sobrar 4 px entre um e outro.
    const fields = [...root.querySelectorAll('input:not([type=checkbox], [type=radio]), select, textarea')].filter(seen).map((field) => [field, field.getBoundingClientRect()]);

    fields.forEach(([field, rect], index) => {
        const glued = fields.slice(index + 1).find(([, other]) => rect.left < other.right + 4 && rect.right > other.left - 4 && rect.top < other.bottom && rect.bottom > other.top);

        if (glued) {
            problems.add(`campo encosta: ${name(field.closest('label') ?? field)} em ${name(glued[0].closest('label') ?? glued[0])}`);
        }
    });

    // Campo: o que não rola com o dedo (lista, data, hora, número e a dica) precisa caber, e o valor em dinheiro também.
    const pen = document.createElement('canvas').getContext('2d', { willReadFrequently: true });

    for (const field of root.querySelectorAll('input, select')) {
        const typed = { date: '00/00/0000', time: '00:00', number: field.value }[field.type] ?? (field.inputMode === 'decimal' && field.value || undefined);
        const text = field.matches('select') ? field.selectedOptions[0]?.label : typed ?? field.placeholder;

        // Exceção: nome de cliente, espaço ou pessoa vai a 255 letras; na lista fechada ele termina em reticências.
        if (!text || !seen(field) || (field.matches('select') && text.length > 40)) {
            continue;
        }

        // Régua com a letra do campo. `clientWidth` não serve: no Chromium e no Firefox ele já vem sem o recuo, no WebKit não.
        const { font, fontVariantNumeric, paddingLeft, paddingRight, borderLeftWidth, borderRightWidth } = style(field);
        const ruler = document.body.appendChild(document.createElement('span'));
        ruler.style.cssText = `position: absolute; white-space: pre; font: ${font}; font-variant-numeric: ${fontVariantNumeric}`;
        ruler.textContent = text;

        const need = ruler.getBoundingClientRect().width;
        const icon = ['date', 'time'].includes(field.type) ? 20 : 0;
        const room = [paddingLeft, paddingRight, borderLeftWidth, borderRightWidth].reduce((left, side) => left - parseFloat(side), field.getBoundingClientRect().width) - icon;
        ruler.remove();

        if (need > room + 1) {
            problems.add(`campo corta "${text}": ${name(field.closest('label') ?? field)}`);
        }
    }

    // Contraste AA do texto desenhado, com transparência e opacidade somadas. Controle desligado é isento na WCAG.
    const colors = new Map();
    const rgba = (color) => {
        if (!colors.has(color)) {
            pen.clearRect(0, 0, 1, 1);
            pen.fillStyle = color;
            pen.fillRect(0, 0, 1, 1);
            colors.set(color, [...pen.getImageData(0, 0, 1, 1).data].map((value) => value / 255));
        }

        return colors.get(color);
    };
    const over = ([red, green, blue, alpha], under) => [red, green, blue].map((value, index) => value * alpha + under[index] * (1 - alpha));
    const luminance = (color) => color.map((value) => (value <= 0.04045 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4)).reduce((sum, value, index) => sum + value * [0.2126, 0.7152, 0.0722][index], 0);

    for (const node of new Set([...lines.map((line) => line.parent), ...[...root.querySelectorAll('input, select, textarea')].filter(seen)])) {
        if (node.closest(':disabled, [aria-disabled=true]')) {
            continue;
        }

        const { color, fontSize, fontWeight } = style(node);
        const chain = path(node, null);
        const back = chain.map((step) => rgba(style(step).backgroundColor)).reduceRight((under, layerColor) => over(layerColor, under), [1, 1, 1]);
        const opacity = chain.reduce((product, step) => product * parseFloat(style(step).opacity), 1);
        const [red, green, blue, alpha] = rgba(color);
        const [dark, light] = [luminance(over([red, green, blue, alpha * opacity], back)), luminance(back)].sort((one, other) => one - other);
        const size = parseFloat(fontSize);
        const minimum = size >= 24 || (size >= 18.66 && Number(fontWeight) >= 700) ? 3 : 4.5;
        const ratio = (light + 0.05) / (dark + 0.05);

        if (ratio < minimum) {
            problems.add(`contraste ${ratio.toFixed(2)} (mínimo ${minimum}): ${name(node)}`);
        }
    }

    // Abas: a pessoa precisa ver em qual está, também atrás do diálogo.
    for (const tabs of document.querySelectorAll('.tabs')) {
        if (tabs.checkVisibility() && tabs.querySelectorAll('[aria-current]').length !== 1) {
            problems.add(`aba ativa: ${tabs.querySelectorAll('[aria-current]').length} em ${name(tabs)}`);
        }
    }

    // Festa no mês: no computador toda caixa diz o nome. No celular o nome fica na lista ou na ficha.
    for (const entry of width >= 1024 ? document.querySelectorAll('.month-day .entry') : []) {
        if (entry.checkVisibility() && !entry.querySelector('.entry-title').checkVisibility()) {
            problems.add(`festa sem nome no mês: ${name(entry)}`);
        }
    }

    // Controles: alvo de 24 px, 44 px de altura com o dedo, e nada por cima, depois de rolar até ele.
    const height = matchMedia('(pointer: coarse)').matches ? 43.5 : 23.5;

    for (const control of root.querySelectorAll('a[href], button, input, select, textarea, summary, video[controls], [tabindex="0"]')) {
        if (!seen(control) && !(control.matches('input') && control.closest('label'))) {
            continue;
        }

        const label = control.matches('[type=checkbox], [type=radio]') ? control.closest('label') : null;
        const target = label ?? control;

        if (!target.checkVisibility({ visibilityProperty: true })) {
            continue;
        }

        target.scrollIntoView({ block: 'center', inline: 'nearest', behavior: 'instant' });

        const rect = target.getClientRects()[0];
        const box = path(target.parentElement, null).find((step) => style(step).display !== 'contents');
        const { left, right } = box.getBoundingClientRect();

        // Margem negativa é recuo de propósito: a orelha do menu e o "Fechar" do diálogo.
        const [before, after] = [style(target).marginLeft, style(target).marginRight].map((margin) => Math.min(0, parseFloat(margin)));
        const excess = Math.max(left - rect.left + before, rect.right - right + after);

        if (style(target).position === 'static' && excess > 1) {
            problems.add(`passa da caixa: ${name(target)}, ${excess.toFixed(1)} px`);
        }

        // Exceção da WCAG 2.5.8: link no meio de uma frase.
        const inSentence = style(target).display === 'inline' && target.parentElement.textContent.trim() !== target.textContent.trim();

        if (!inSentence && (rect.width < 23.5 || rect.height < height)) {
            problems.add(`alvo de ${Math.round(rect.width)} x ${Math.round(rect.height)} px: ${name(target)}`);
        }

        const [x, y] = [rect.left + rect.width / 2, rect.top + Math.min(rect.height, innerHeight) / 2];
        // O Firefox devolve o controle mesmo fora da área visível: ali vale a posição.
        const hit = x >= 0 && x < innerWidth && y >= 0 && y < innerHeight ? document.elementFromPoint(x, y) : null;

        if (!hit || !(target.contains(hit) || hit.contains(control) && hit.matches('label'))) {
            problems.add(`fora do alcance: ${name(target)}, coberto por ${hit ? name(hit) : 'nada, está fora da tela'}`);
        }
    }

    scrollTo({ top: 0, behavior: 'instant' });

    return [...problems];
};
