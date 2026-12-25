const prefersDark = window.matchMedia('(prefers-color-scheme: dark)');

const apply = (appearance) => {
    localStorage.setItem('appearance', appearance);

    document.documentElement.classList.toggle(
        'dark',
        appearance === 'dark' || (appearance === 'system' && prefersDark.matches),
    );
};

window.appearance = {
    get current() {
        return localStorage.getItem('appearance') ?? 'system';
    },
    set(appearance) {
        apply(appearance);
    },
};

prefersDark.addEventListener('change', () => {
    if (window.appearance.current === 'system') {
        apply('system');
    }
});

// Quem usa teclado perde o foco quando o Livewire desabilita o botão para gravar ou tira
// da tela o que abriu o diálogo. O foco volta ao mesmo elemento ou ao vizinho mais próximo.
let trail = [];

const restoreFocus = (attempts = 20) => {
    const [lost, ...ancestors] = trail;

    if (!lost || document.activeElement !== document.body) {
        return;
    }

    if (lost.isConnected && lost.disabled && attempts > 0) {
        setTimeout(() => restoreFocus(attempts - 1), 50);

        return;
    }

    const neighbors = ancestors.flatMap((node) => [...node.querySelectorAll('button, a[href], input, select, textarea')]);

    [lost, document.getElementById(lost.id), ...neighbors]
        .find((node) => node?.isConnected && !node.disabled && node.checkVisibility())
        ?.focus();
};

document.addEventListener('focusin', ({ target }) => {
    trail = [];

    for (let node = target; node && node !== document.body; node = node.parentElement) {
        trail.push(node);
    }
});

document.addEventListener('pointerdown', ({ target }) => {
    if (!trail[0]?.contains(target)) {
        trail = [];
    }
});

// No mês o Tab para num dia só, e as setas andam pelos outros.
const steps = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 };

document.addEventListener('keydown', (event) => {
    const day = event.target.closest?.('.day-link');

    if (!day || !(event.key in steps)) {
        return;
    }

    const days = [...document.querySelectorAll('.day-link')];
    const next = days[days.indexOf(day) + steps[event.key]];

    event.preventDefault();

    if (next) {
        day.tabIndex = -1;
        next.tabIndex = 0;
        next.focus();
    }
});

// Abrir um dia troca a página, e o foco volta para ele no mês, se o mês estiver à vista.
let openedDay = '';

document.addEventListener('livewire:navigate', () => {
    openedDay = document.activeElement?.closest('.month-day')?.dataset.date ?? '';
});

document.addEventListener('livewire:navigated', () => {
    if (openedDay !== '') {
        document.querySelector(`[data-date="${openedDay}"] .day-link`)?.focus({ preventScroll: true });
    }
});

document.addEventListener('livewire:init', () => {
    window.Livewire.hook('commit', ({ respond }) => respond(() => setTimeout(restoreFocus)));
});
