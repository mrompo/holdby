// Botones de copiar. Sin JavaScript el texto sigue a la vista y se copia a mano.
for (const box of document.querySelectorAll('[data-copy]')) {
    const source = box.querySelector('[data-copy-source]');
    const button = box.querySelector('[data-copy-button]');
    const status = box.querySelector('[data-copy-status]');

    button.hidden = false;
    button.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(source.value);
            status.textContent = 'Copiado.';
        } catch {
            // Sin HTTPS el navegador no deja escribir en el portapapeles.
            source.select();
            let copied = false;
            try {
                copied = document.execCommand('copy');
            } catch {
                // Algunos navegadores lo niegan lanzando: el texto ya está seleccionado.
            }
            status.textContent = copied ? 'Copiado.' : 'Selecciona el texto y cópialo.';
        }
    });
}
