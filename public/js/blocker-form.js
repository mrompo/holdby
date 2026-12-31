// El formulario de un bloqueo: lleva el foco a donde toca y explica en español lo que falla al hablar con el
// servidor. Livewire lo haría en inglés o taparía la página. Lo escrito sigue siempre en su campo.
document.addEventListener('livewire:initialized', () => {
    document.querySelector('[data-form-loading]')?.remove();
    document.querySelector('[data-blocker-form] fieldset')?.removeAttribute('disabled');
});

document.addEventListener('livewire:init', () => {
    const { Livewire } = window;
    const MESSAGES = {
        401: 'Tu sesión se ha cerrado y no se ha guardado nada. Copia lo que has escrito antes de volver a entrar.',
        403: 'Ya no tienes permiso para crear ni corregir bloqueos en este proyecto. No se ha guardado nada.',
        404: 'Algo de lo que has elegido ya no existe. No se ha guardado nada.',
        409: 'Ha cambiado mientras lo hacías y no se ha guardado nada. Lo que has escrito sigue aquí.',
        419: 'La página ha caducado y no se ha guardado nada. Copia lo que has escrito y vuelve a abrirla.',
        429: 'Son demasiadas peticiones seguidas. Espera un momento y vuelve a intentarlo.',
        network: 'No se ha podido conectar. Lo que has escrito sigue aquí: vuelve a intentarlo.',
        other: 'Algo ha fallado y no sabemos si se ha guardado. Lo que has escrito sigue aquí: vuelve a intentarlo.',
    };
    const show = (message) => {
        const place = document.querySelector('[data-form-failure]');

        if (place !== null) {
            place.textContent = message;
            place.scrollIntoView({ block: 'nearest' });

            // Mientras se envía, Livewire desactiva el botón y el foco se pierde. A quien sigue en un campo no se le quita.
            if (message !== '' && (document.activeElement === document.body || document.activeElement?.disabled)) {
                place.focus({ preventScroll: true });
            }
        }
    };

    // Dónde estaba la persona al pedir algo.
    let asked = null;

    Livewire.interceptRequest(({ request, onSend, onResponse, onError, onFailure, onRedirect }) => {
        onSend(() => {
            // Cuando cambian todas las opciones, Livewire apunta como enviada la misma lista en la que se sigue
            // escribiendo, y al recibir la respuesta borra lo escrito entretanto. Con una copia, lo conserva.
            request.messages.forEach((message) => {
                message.updates = JSON.parse(JSON.stringify(message.updates));
            });
            asked = document.activeElement;
            show('');
        });
        onResponse(({ response }) => {
            // Si la red se corta a mitad de la respuesta, Livewire no avisa y deja el formulario desactivado.
            response.clone().text().catch(() => {
                if (!request.isCancelled()) {
                    request.cancel();
                    show(MESSAGES.other);
                }
            });
        });
        onError(({ response, body, preventDefault }) => {
            preventDefault();
            // Con un 409, el servidor explica en texto quién lo ha cambiado o en qué estado está.
            const reason = response.status === 409 && response.headers.get('Content-Type')?.startsWith('text/plain') ? body : '';
            show(reason || (MESSAGES[response.status] ?? MESSAGES.other));
        });
        onFailure(() => show(MESSAGES.network));
        onRedirect(({ url, preventDefault }) => {
            // Al enviarlo bien también se redirige. A la entrada solo se va si la sesión se ha cerrado, y sin
            // avisar se perdería lo escrito.
            if (url.split('?')[0] === document.querySelector('[data-form-failure]')?.dataset.login) {
                preventDefault();
                show(MESSAGES[401]);
            }
        });
    });

    Livewire.on('focus-field', ({ id }) => {
        const before = asked ?? document.activeElement;
        asked = null;

        // Cuando ya está puesto lo que se acaba de recibir. Si desde que lo pidió la persona ha entrado en otro campo,
        // se queda en él: lo que está escribiendo iría a parar al que recibiera el foco.
        requestAnimationFrame(() => requestAnimationFrame(() => {
            if (document.activeElement === before || document.activeElement === document.body) {
                document.getElementById(id)?.focus();
            }
        }));
    });
});
