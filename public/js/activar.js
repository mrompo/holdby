// Abre el enlace de activación sin pegarlo. El secreto va detrás de la almohadilla, que el navegador no envía al
// servidor: se quita de la barra de direcciones y se manda en el cuerpo. Sin JavaScript, se pega a mano.
const card = document.querySelector('[data-paste-link]');
const status = document.querySelector('[data-opening-link]');
const form = card.querySelector('form');
const field = form.elements.link;

function openLink() {
    const secret = location.hash.slice(1);

    // «#contenido» es el salto del teclado, no un enlace.
    if (secret === '' || secret === 'contenido') {
        return;
    }

    history.replaceState(null, '', location.pathname);
    field.value = secret;
    card.hidden = true;
    status.textContent = 'Abriendo tu enlace…';
    form.submit();
}

// Al volver atrás, algunos navegadores enseñan la página tal como se dejó.
addEventListener('pageshow', (event) => {
    if (event.persisted) {
        field.value = '';
        card.hidden = false;
        status.textContent = '';
    }
});
// Otro enlace abierto en esta misma pestaña solo cambia lo que va tras la almohadilla.
addEventListener('hashchange', openLink);
openLink();
