// A folha do calendário vira quando a pessoa troca de salão. A troca em si é só CSS.
document.querySelector('[data-calendar]')?.addEventListener('change', (event) => event.currentTarget.classList.add('is-turned'));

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

    document.querySelectorAll('[data-race] button, #disputa [data-controls]').forEach((element) => (element.hidden = false));
    reset();
}
