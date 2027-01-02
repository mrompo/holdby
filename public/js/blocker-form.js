// Los formularios de un bloqueo, el de escribirlo y el de aprobarlo: lleva el foco a donde toca y explica en español lo que falla al hablar con el
// servidor. Livewire lo haría en inglés o taparía la página. Lo escrito sigue siempre en su campo.
document.addEventListener('livewire:initialized', () => {
    document.querySelector('[data-form-loading]')?.remove();
    document.querySelector('[data-blocker-form] fieldset')?.removeAttribute('disabled');
});

// En el grupo de opciones, a donde va el foco al quitar una, no se escribe: el espacio bajaría la página.
document.addEventListener('keydown', (event) => {
    if (event.key === ' ' && event.target.matches('[data-blocker-form] [role=group]')) {
        event.preventDefault();
    }
});

document.addEventListener('livewire:init', () => {
    const { Livewire } = window;
    const MESSAGES = {
        401: 'Tu sesión se ha cerrado y no se ha guardado nada. Copia lo que has escrito antes de volver a entrar.',
        403: 'Ya no tienes permiso para hacer esto en este proyecto. No se ha guardado nada.',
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

    // Dónde estaba la persona al pedir lo que se acaba de recibir. Se apunta al pedirlo y no al enviarlo: lo segundo que
    // se pide espera a lo primero, y cuando sale la persona puede estar ya en otro campo.
    let asked = null;

    Livewire.interceptAction(({ action }) => {
        action.askedFrom = document.activeElement;
    });
    Livewire.interceptMessage(({ message, onSuccess }) => {
        onSuccess(() => {
            asked = [...message.actions].at(-1)?.askedFrom ?? null;
        });
    });

    Livewire.interceptRequest(({ request, onSend, onResponse, onError, onFailure, onRedirect }) => {
        onSend(() => {
            // Cuando cambian todas las opciones, Livewire apunta como enviada la misma lista en la que se sigue
            // escribiendo, y al recibir la respuesta borra lo escrito entretanto. Con una copia, lo conserva.
            request.messages.forEach((message) => {
                if (message.updates) {
                    message.updates = JSON.parse(JSON.stringify(message.updates));
                }
            });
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

            // Quien aprueba sigue en la misma página: se le enseña qué ha cambiado, y lo elegido no se pierde.
            const reviewing = document.querySelector('[data-shows-changes]');

            if (response.status === 409 && reviewing !== null) {
                setTimeout(() => Livewire.find(reviewing.getAttribute('wire:id')).call('showChanges'));
            }
        });
        onFailure(() => show(MESSAGES.network));
        onRedirect(({ url, preventDefault }) => {
            // Al enviarlo bien también se redirige. A la entrada solo se va si la sesión se ha cerrado, y sin
            // avisar se perdería lo escrito.
            if (url.split('?')[0] === document.querySelector('[data-form-failure]')?.dataset.login) {
                preventDefault();
                // Livewire no da por terminada la petición, y lo que desactivó mientras tanto se quedaría así.
                request.cancel();
                show(MESSAGES[401]);
            }
        });
    });

    Livewire.on('focus-field', ({ id }) => {
        const place = document.getElementById(id);
        const now = document.activeElement;
        // No se olvida dónde estaba: una respuesta puede pedir mover el foco dos veces.
        const moved = asked !== null && now !== asked && now !== document.body;

        // A un grupo se va también desde uno de sus campos, y sin esperar: al quitar una opción, en él hay ahora otra, y
        // lo que se sigue tecleando caería en ella.
        if (place !== now && place?.contains(now)) {
            place.focus({ preventScroll: true });
            // El teclado de un móvil y las tildes escriben donde quedó el cursor, aunque el foco ya no esté allí.
            document.getSelection()?.removeAllRanges();

            return;
        }

        // Si desde que lo pidió la persona ha entrado en otro campo, o entra ahora, se queda en él: lo que está
        // escribiendo iría a parar al que recibiera el foco.
        if (moved) {
            return;
        }

        // Cuando ya está puesto lo que se acaba de recibir.
        requestAnimationFrame(() => requestAnimationFrame(() => {
            if (document.activeElement === now || document.activeElement === document.body) {
                document.getElementById(id)?.focus();
            }
        }));
    });
});
