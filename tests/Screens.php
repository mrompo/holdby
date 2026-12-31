<?php

// Ayudas para probar las pantallas en un navegador, con sus protecciones y en un móvil.

/** Con las protecciones puestas (RNF-16). Sin decirlo, Pest abre las páginas sin aplicar la política de contenido. */
const PROTECTED_BROWSER = ['bypassCSP' => false];

const NARROW = [...PROTECTED_BROWSER, 'viewport' => ['width' => 360, 'height' => 740]];

/** Nada se sale por la derecha, y cada rótulo de la barra cabe en su sitio. */
const FITS = <<<'JS'
    (() => {
        const width = document.documentElement.clientWidth;
        const outside = [...document.querySelectorAll('main *, .page-tabs *')].filter((element) => {
            const box = element.getBoundingClientRect();

            return box.width > 0 && (box.right > width + 1 || box.left < -1) && element.closest('.hb-sr') === null;
        });

        return width === 360 && document.documentElement.scrollWidth <= width && outside.length === 0;
    })()
    JS;

/** El aviso de que algo ha fallado se lee entero: no lo tapa la cabecera, que se queda fija arriba. */
const READS_FAILURE = <<<'JS'
    (() => {
        const notice = document.querySelector('[data-form-failure]');
        const box = notice.getBoundingClientRect();

        return box.height > 0 && [0.1, 0.3, 0.5, 0.7, 0.9].every((part) => document.elementFromPoint(box.left + box.width / 2, box.top + box.height * part) === notice);
    })()
    JS;
