// O livro: tocar num dia abre a ficha dele na página direita, sem rolar nem mudar o endereço. No celular a ficha toma o lugar do mês.
const calendar = document.querySelector('[data-calendar]');

if (calendar) {
    const days = [...calendar.querySelectorAll('.day-link')];
    const free = calendar.querySelector('#dia-livre');
    const steps = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 };

    const open = (link) => {
        const sheet = calendar.querySelector(link.hash) ?? free;

        if (sheet === free) {
            sheet.querySelector('[data-free-number]').textContent = link.dataset.day;
        }

        days.forEach((day) => {
            day.tabIndex = day === link ? 0 : -1;
            link === day ? day.setAttribute('aria-current', 'true') : day.removeAttribute('aria-current');
        });
        calendar.querySelectorAll('.day').forEach((day) => day.classList.remove('is-open', 'leaf'));
        void sheet.offsetWidth;
        sheet.classList.add('is-open', 'leaf');
        calendar.classList.add('at-day');
        sheet.focus({ preventScroll: true });

        // No celular a ficha entra no lugar do mês: se o alto dela ficou acima da tela, a pessoa cairia no meio do texto.
        if (sheet.getBoundingClientRect().top < 0) {
            calendar.scrollIntoView({ behavior: 'instant' });
        }
    };

    days.forEach((link) => link.addEventListener('click', (event) => {
        event.preventDefault();
        open(link);
    }));

    // O Tab para num dia só, e as setas andam pelos outros.
    calendar.addEventListener('keydown', (event) => {
        const next = days[days.indexOf(event.target) + steps[event.key]];

        if (days.includes(event.target) && event.key in steps) {
            event.preventDefault();
            next?.focus();
        }
    });

    calendar.querySelector('[data-back]').addEventListener('click', () => {
        calendar.classList.remove('at-day');
        calendar.querySelector('.day-link[aria-current]').focus({ preventScroll: true });
    });

    // A mesma resposta do produto: orçamento não segura a data, as outras seguram.
    calendar.querySelectorAll('[data-try]').forEach((button) => button.addEventListener('click', () => {
        const { party, period } = button.closest('[data-party]').dataset;
        const answer = button.parentElement.querySelector('[data-answer]');

        answer.textContent = period
            ? `Espaço ocupado por "${party}", de ${period}.`
            : `Pode marcar: "${party}" ainda é orçamento e não segura a data.`;
        answer.className = period ? 'is-danger' : 'is-free';
    }));

    days.forEach((day) => {
        day.tabIndex = day.hasAttribute('aria-current') ? 0 : -1;
        // O dia livre também ganha endereço próprio, para abrir o dia certo em outra aba.
        day.hash = `dia-${day.dataset.day}`;
    });

    // Endereço que já traz o dia: link copiado ou aberto em outra aba.
    const openFromAddress = () => {
        const link = days.find((day) => day.hash === location.hash);

        if (link) {
            open(link);
        }
    };

    addEventListener('hashchange', openFromAddress);
    openFromAddress();
}

// A aba do índice acompanha a página aberta.
const tabs = [...document.querySelectorAll('.index a[href^="#"]')];
const spreads = [...document.querySelectorAll('.spread')];

const reader = new IntersectionObserver((entries) => {
    const reading = entries.find((entry) => entry.isIntersecting)?.target;

    if (reading) {
        // Página sem aba própria fica na aba da anterior.
        const marked = spreads.slice(0, spreads.indexOf(reading) + 1).findLast((spread) => tabs.some((tab) => tab.hash === `#${spread.id}`));

        tabs.forEach((tab) => (tab.hash === `#${marked?.id}` ? tab.setAttribute('aria-current', 'true') : tab.removeAttribute('aria-current')));
    }
}, { rootMargin: '-45% 0px -54%' });

spreads.forEach((spread) => reader.observe(spread));

// A disputa da página: a mesma regra do produto, meia hora ocupada por uma festa só.
const race = document.querySelector('[data-race]');

if (race) {
    const slots = [...race.querySelectorAll('[data-book] i')];
    const requests = [...race.querySelectorAll('[data-request]')];
    const verdict = race.querySelector('[data-verdict]');
    const book = new Array(slots.length).fill(null);

    const stamp = (request, text, status) => {
        const badge = request.querySelector('[data-state]');

        badge.textContent = text;
        badge.className = `badge ${status}`;
    };

    const say = (message, danger = false) => {
        verdict.textContent = message;
        verdict.classList.toggle('is-danger', danger);
    };

    const hold = (request) => {
        const from = Number(request.dataset.from);
        const to = Number(request.dataset.to);
        const taken = book.slice(from, to).find((owner) => owner !== null);

        slots.forEach((slot) => slot.classList.remove('clash'));

        if (taken) {
            // Ler a largura reinicia a animação quando a mesma recusa se repete.
            void race.offsetWidth;
            slots.slice(from, to).forEach((slot, index) => slot.classList.toggle('clash', book[from + index] !== null));

            if (taken !== request) {
                stamp(request, 'Recusada', 'is-danger');
            }

            say(`Espaço ocupado por "${taken.dataset.name}", de ${taken.dataset.period}.`, true);

            return;
        }

        slots.slice(from, to).forEach((slot, index) => {
            book[from + index] = request;
            slot.style.setProperty('--at', index);
            slot.classList.add('taken');
        });
        stamp(request, 'Pré-reserva', 'is-held');
        request.querySelector('button').setAttribute('aria-disabled', 'true');
        say(`${request.dataset.name}: pré-reserva feita.`);
    };

    const reset = () => {
        book.fill(null);
        slots.forEach((slot) => slot.classList.remove('taken', 'clash'));
        requests.forEach((request) => {
            stamp(request, 'Orçamento', 'is-quote');
            request.querySelector('button').removeAttribute('aria-disabled');
        });
        say('Livro em branco: três orçamentos, nenhum segura a data.');
    };

    requests.forEach((request) => request.querySelector('button').addEventListener('click', () => hold(request)));
    race.querySelector('[data-reset]').addEventListener('click', reset);
    race.querySelector('[data-together]').addEventListener('click', () => {
        reset();

        // Quem chega primeiro muda a cada vez, como na vida real; o resultado nunca tem sobreposição.
        const order = [...requests].sort(() => Math.random() - 0.5);

        order.forEach(hold);

        const held = requests.filter((request) => book.includes(request)).map((request) => request.dataset.name);

        say(`Chegou primeiro: ${order[0].dataset.name}. Ficou no livro: ${held.join(' e ')}.`);
    });

    race.querySelectorAll('button').forEach((button) => (button.hidden = false));
    reset();
}

// O que só funciona com JavaScript aparece por aqui.
document.querySelectorAll('[data-js]').forEach((element) => (element.hidden = false));
