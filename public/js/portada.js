// El ejemplo de la portada. Sin JavaScript se leen el tablero y las opciones, y no hay controles.
// No envía ni guarda nada: solo mueve la tarjeta que ya está en la página.
for (const demo of document.querySelectorAll('[data-demo]')) {
    const $ = (name) => demo.querySelector(`[data-demo-${name}]`);
    const [tile, badge, detail, form, send, key, status, again] =
        ['tile', 'badge', 'detail', 'form', 'send', 'key', 'status', 'again'].map($);
    const still = matchMedia('(prefers-reduced-motion: reduce)');
    const waiting = detail.textContent;
    const outcomes = {
        done: { detail: 'Resuelto hoy', status: 'En marcha. El equipo ya puede seguir, y todos ven que está resuelto.' },
        review: { detail: 'El equipo lo está corrigiendo', status: 'Sigue en pausa. El equipo ha recibido tu objeción. Lo corregirá y volverá a pedírtelo.' },
    };
    const column = (name) => demo.querySelector(`[data-demo-column="${name}"]`);
    const chosen = () => form.querySelector(':checked');

    const label = () => {
        send.disabled = !chosen();
        send.textContent = !chosen() ? 'Elige una opción'
            : chosen().value === 'review' ? 'Enviar mi objeción' : 'Confirmar mi decisión';
    };

    const move = (name) => {
        const before = tile.getBoundingClientRect();
        column(name).querySelector('h3').after(tile);
        for (const each of demo.querySelectorAll('[data-demo-column]')) {
            each.querySelector('h3 span:last-child').textContent = each.querySelectorAll('article').length;
        }

        const after = tile.getBoundingClientRect();
        const x = before.left - after.left;
        const y = before.top - after.top;
        if (!still.matches) {
            tile.animate([
                { transform: `translate(${x}px, ${y}px)` },
                { transform: `translate(${x / 2}px, ${y / 2 - 18}px) rotate(3deg)` },
                { transform: 'none' },
            ], { duration: 700, easing: 'cubic-bezier(.4, 0, .2, 1)' });
        }
        reveal(after);
    };

    // En el móvil las columnas van una debajo de otra: se enseña a dónde ha ido la tarjeta, sin sacar de la
    // pantalla lo que tiene el foco. Si no caben las dos cosas, gana el foco.
    const reveal = (card) => {
        const bar = 96;
        const focused = document.activeElement.getBoundingClientRect();
        const wanted = card.top < bar || card.bottom > innerHeight ? card.top - 160 : 0;
        const top = Math.min(Math.max(wanted, focused.bottom + 16 - innerHeight), focused.top - bar);
        if (top) {
            scrollBy({ top, behavior: still.matches ? 'auto' : 'smooth' });
        }
    };

    // Al responder y al volver a empezar se cambian las mismas cosas.
    const show = (name) => {
        const answer = outcomes[name];
        badge.hidden = Boolean(answer);
        detail.textContent = answer?.detail ?? waiting;
        form.hidden = Boolean(answer);
        key.toggleAttribute('hidden', !answer);
        again.hidden = !answer;
        status.textContent = answer?.status ?? '';
        // La tecla de la apertura también pasa a play.
        document.body.dataset.state = name === 'done' ? 'ok' : 'paused';
    };

    form.addEventListener('change', label);
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        if (!chosen()) return;

        const name = chosen().value;
        show(name);
        again.focus({ preventScroll: true });
        move(name);
    });
    again.addEventListener('click', () => {
        form.reset();
        label();
        show('waiting');
        form.querySelector('input').focus({ preventScroll: true });
        move('waiting');
    });

    // El navegador puede recordar lo marcado al volver atrás.
    form.reset();
    $('static').hidden = true;
    form.hidden = false;

    const press = document.querySelector('[data-demo-press]');
    press.href = `#${demo.id}`;
    press.setAttribute('aria-label', press.dataset.demoPress);
}
