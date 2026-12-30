<?php

// La portada en un navegador de verdad (RF-48): el ejemplo, el teclado, el móvil, sin JavaScript y los dos modos.

/** @param array<string, mixed> $options Cómo es el equipo de quien la abre. */
function openLanding(array $options = []): mixed
{
    return visit('/', $options);
}

/** En qué columna está la tarjeta del ejemplo, los contadores, lo que dice debajo y la tecla. */
const BOARD = <<<'JS'
    (() => {
        const tile = document.querySelector('[data-demo-tile]');
        // Por su tamaño: «checkVisibility» no ve un «display: none» en un grupo del dibujo.
        const shown = (symbol) => symbol.getBoundingClientRect().width > 0
            && getComputedStyle(symbol).visibility === 'visible' && getComputedStyle(symbol).opacity === '1';
        // Uno de los dos, y solo uno: una tecla sin símbolo no está en pausa.
        const face = (key) => {
            const [play, pause] = ['play', 'pause'].map((name) => shown(key.querySelector(`.hb-key__${name}`)));

            return play === pause ? 'sin estado' : play ? 'play' : 'pausa';
        };

        return [
            tile.closest('[data-demo-column]').dataset.demoColumn,
            [...document.querySelectorAll('[data-demo-column] h3 span:last-child')].map((count) => count.textContent).join(),
            tile.querySelector('[data-demo-detail]').textContent,
            [...document.querySelectorAll('.hb-key')]
                .filter((key) => key.checkVisibility())
                .map(face)
                .join(),
        ].join(' | ');
    })()
    JS;

/** Espera a que acaben el desplazamiento y las animaciones, sin contar el tiempo. */
const SETTLED = <<<'JS'
    async () => {
        let last;
        for (let still = 0; still < 10; last = scrollY) {
            await new Promise(requestAnimationFrame);
            still = scrollY === last ? still + 1 : 0;
        }
        await Promise.all(document.getAnimations().map((animation) => animation.finished));
    }
    JS;

const WAITING = 'waiting | 2,1,1 | Espera desde hace 2 días | pausa';

const FOCUSED = <<<'JS'
    (() => {
        const element = document.activeElement;

        return element.matches('input') ? element.closest('label').textContent.trim().split(/\s{2,}/)[0]
            : element.textContent.trim();
    })()
    JS;

test('CA-169: la portada se entiende sin JavaScript', function () {
    $page = openLanding(['javaScriptEnabled' => false]);

    $page->assertSee('App de reservas')
        ->assertSee('Textos de la app en francés')
        ->assertSee('Producto puede elegir las dos tarjetas habituales, añadir una tercera o pedir que se corrija la petición.')
        ->assertSee('De la pausa al play')
        ->assertSee('Se entiende sin trabajar en desarrollo');

    // El tablero entero, con sus tarjetas: sus textos también salen en otras partes de la página.
    $page->assertScript(<<<'JS'
        [...document.querySelectorAll('.landing-columns article')]
            .filter((tile) => tile.checkVisibility({ visibilityProperty: true })).length
        JS, 4);

    // Ningún botón ni campo a la vista, y ningún enlace que solo sirva para probar el ejemplo.
    $page->assertScript(<<<'JS'
        [...document.querySelectorAll('button, input, a[href="#ejemplo"], [aria-label="Probar el ejemplo"]')]
            .filter((control) => control.checkVisibility()).length === 0
        JS);
});

test('CA-170: el ejemplo empieza sin nada elegido', function () {
    $page = openLanding();

    $page->assertSee('Las dos tarjetas habituales')
        ->assertDontSee('Producto puede elegir las dos tarjetas')
        ->assertCount('[data-demo-form] input:checked', 0)
        ->assertSeeIn('[data-demo-form] label:first-child', 'Recomendada')
        ->assertSeeIn('[data-demo-send]', 'Elige una opción')
        ->assertDisabled('[data-demo-send]')
        ->assertNoJavaScriptErrors();

    $page->assertScript(BOARD, WAITING);
});

test('CA-171: al responder, el trabajo pasa de la pausa al play', function (string $option) {
    $page = openLanding();

    $page->click($option)->assertSeeIn('[data-demo-send]', 'Confirmar mi decisión')->assertEnabled('[data-demo-send]');
    $page->assertScript(BOARD, WAITING);

    // La región que se anuncia está en la página antes de escribir en ella: si no, no siempre se lee.
    $page->assertScript(<<<'JS'
        document.querySelector('[data-demo-status]').getAttribute('role') === 'status'
            && document.querySelector('[data-demo-status]').closest('[hidden], [aria-hidden]') === null
            && document.querySelector('[data-demo-status]').checkVisibility({ visibilityProperty: true })
            && document.querySelector('[data-demo-status]').textContent === ''
        JS);
    // Se cuentan al salir: la lista de recursos solo apunta las que ya han terminado.
    $page->script(<<<'JS'
        () => {
            window.requests = performance.getEntriesByType('resource').length;
            window.sent = 0;
            for (const [owner, name] of [[window, 'fetch'], [XMLHttpRequest.prototype, 'send'], [navigator, 'sendBeacon']]) {
                const original = owner[name];
                owner[name] = function (...options) {
                    window.sent++;

                    return original.apply(this, options);
                };
            }
        }
        JS);

    $page->click('[data-demo-send]');

    $page->assertScript(BOARD, 'done | 1,1,2 | Resuelto hoy | play,play')
        ->assertSeeIn('[data-demo-status]', 'En marcha. El equipo ya puede seguir, y todos ven que está resuelto.');
    // Lo que se ve en la tarjeta: ni la respuesta ni que vencía hoy.
    $page->assertScript('document.querySelector("[data-demo-tile]").innerText.split("\n").filter(Boolean).join(" · ")',
        'Qué tarjetas se admiten · Producto · Resuelto hoy');
    // Sigue en la misma página y no ha pedido nada.
    $page->assertScript('window.sent === 0 && window.requests === performance.getEntriesByType("resource").length && location.search === ""');
})->with(['Las dos tarjetas habituales', 'También una tercera']);

test('CA-172: una objeción no quita la pausa', function () {
    $page = openLanding();

    $page->click('Ninguna me convence')->assertSeeIn('[data-demo-send]', 'Enviar mi objeción')->click('[data-demo-send]');

    $page->assertScript(BOARD, 'review | 1,2,1 | El equipo lo está corrigiendo | pausa,pausa')
        ->assertSeeIn('[data-demo-status]', 'Sigue en pausa. El equipo ha recibido tu objeción. Lo corregirá y volverá a pedírtelo.');
    $page->assertScript('document.querySelector("[data-demo-tile]").innerText.split("\n").filter(Boolean).join(" · ")',
        'Qué tarjetas se admiten · Producto · El equipo lo está corrigiendo');
});

test('CA-173: el ejemplo se completa en el móvil y con el teclado', function (string $option) {
    // Ni la página se ensancha ni nada del ejemplo se sale por un lado, que el escenario recorta sin avisar.
    $fits = <<<'JS'
        document.documentElement.scrollWidth === 360 && window.innerWidth === 360
            && [...document.querySelectorAll('#ejemplo .landing-window, #ejemplo .landing-window *')]
                .filter((element) => element.checkVisibility())
                .every((element) => element.getBoundingClientRect().left >= 0 && element.getBoundingClientRect().right <= 360)
        JS;

    // Lo que tiene el foco queda en la pantalla, y debajo de la barra.
    $focusSeen = '(() => { const r = document.activeElement.getBoundingClientRect(); return r.top >= 80 && r.bottom <= innerHeight; })()';

    // A 360 px, también en un móvil bajo.
    foreach ([740, 640] as $height) {
        $page = openLanding(['viewport' => ['width' => 360, 'height' => $height], 'hasTouch' => true]);
        $page->assertScript($fits);
        $page->click($option);
        $page->click('[data-demo-send]')->assertSee('Volver a empezar')->assertScript($fits);
        $page->script(SETTLED);
        $page->assertScript($focusSeen);
        $page->click('[data-demo-again]')->assertSee('Elige una opción')->assertScript($fits);
        $page->script(SETTLED);
        $page->assertScript($focusSeen);
        $page->assertScript(BOARD, WAITING);
    }

    // Solo con el teclado, sin perder el foco.
    $page = openLanding();
    $page->assertSee('Las dos tarjetas habituales');
    $page->keys('.landing-hero a[href="#como"]', 'Tab');
    $page->assertScript(FOCUSED, 'Las dos tarjetas habitualesRecomendada');

    if ($option === 'Ninguna me convence') {
        $page->keys('*:focus', 'ArrowDown');
        $page->keys('*:focus', 'ArrowDown');
    } else {
        $page->keys('*:focus', 'Space');
    }

    $page->assertRadioSelected('demo-option', $option === 'Ninguna me convence' ? 'review' : 'done');
    $page->keys('*:focus', 'Tab');
    $page->assertScript('document.activeElement.matches("[data-demo-send]:focus-visible")');
    $page->keys('*:focus', 'Enter');
    $page->assertScript('document.activeElement.matches("[data-demo-again]:focus-visible")');
    $page->keys('*:focus', 'Enter');
    $page->assertScript('document.activeElement.matches("[data-demo-form] label:first-child input:focus-visible")');
    $page->assertScript(BOARD, WAITING);
})->with(['Las dos tarjetas habituales', 'Ninguna me convence']);

/** El contraste entre dos colores «rgb(…)», según las WCAG. */
const CONTRAST = <<<'JS'
    const contrast = (first, second) => {
        const light = (colour) => colour.match(/[\d.]+/g).slice(0, 3)
            .map((value) => value / 255)
            .map((value) => value <= .03928 ? value / 12.92 : ((value + .055) / 1.055) ** 2.4)
            .reduce((sum, value, index) => sum + value * [.2126, .7152, .0722][index], 0);
        const [low, high] = [light(first), light(second)].sort((a, b) => a - b);

        return (high + .05) / (low + .05);
    };
    JS;

/** Los textos a la vista que no llegan a su contraste: axe se salta los que no sabe sobre qué fondo están. */
const LOW_CONTRAST = '(() => {'.CONTRAST.<<<'JS'
        const canvas = document.createElement('canvas').getContext('2d', { willReadFrequently: true });
        // Pinta los colores uno encima de otro, sobre blanco, y dice cuál queda.
        const painted = (colours) => {
            for (const colour of ['white', ...colours]) {
                canvas.fillStyle = colour;
                canvas.fillRect(0, 0, 1, 1);
            }

            return `rgb(${canvas.getImageData(0, 0, 1, 1).data.slice(0, 3).join()})`;
        };

        return [...document.body.querySelectorAll('*')]
            .filter((element) => [...element.childNodes].some((node) => node.nodeType === 3 && node.textContent.trim()))
            .filter((element) => element.checkVisibility({ visibilityProperty: true }) && !element.closest(':disabled'))
            .filter((element) => {
                const backgrounds = [];
                for (let each = element; each; each = each.parentElement) {
                    backgrounds.unshift(getComputedStyle(each).backgroundColor);
                }
                const style = getComputedStyle(element);
                const size = parseFloat(style.fontSize);
                const large = size >= 24 || (size >= 18.66 && style.fontWeight >= 700);

                return contrast(painted([...backgrounds, style.color]), painted(backgrounds)) < (large ? 3 : 4.5);
            })
            .map((element) => element.textContent.trim())
            .join(' | ');
    })()
    JS;

test('CA-174: la portada sigue el modo del equipo', function (string $scheme, string $page_colour) {
    $page = openLanding(['colorScheme' => $scheme]);

    $page->assertScript('getComputedStyle(document.body).backgroundColor', $page_colour);
    $page->assertNoAccessibilityIssues();
    $page->assertScript(LOW_CONTRAST, '');

    $page->click('Las dos tarjetas habituales');
    $page->click('[data-demo-send]')->assertSee('En marcha.')->script(SETTLED);
    $page->assertNoAccessibilityIssues();
    $page->assertScript(LOW_CONTRAST, '');
    $page->click('[data-demo-again]')->click('Ninguna me convence');
    $page->click('[data-demo-send]')->assertSee('Sigue en pausa.')->script(SETTLED);
    $page->assertNoAccessibilityIssues();
    $page->assertScript(LOW_CONTRAST, '');
})->with([
    'en claro' => ['light', 'rgb(255, 255, 255)'],
    'en oscuro' => ['dark', 'rgb(15, 26, 38)'],
]);

test('CA-174: el foco del cierre y la opción elegida se ven en los dos modos', function (string $scheme) {
    $page = openLanding(['colorScheme' => $scheme]);

    // Se llega con el teclado, que es cuando se dibuja el foco.
    $page->assertSee('Entrar en HoldBy');
    $page->keys('.landing-end a', 'Shift+Tab');
    $page->keys('*:focus', 'Tab');

    $page->assertScript('(() => {'.CONTRAST.<<<'JS'
            const link = document.querySelector('.landing-end a');
            const style = getComputedStyle(link);

            return link.matches(':focus-visible') && style.outlineStyle === 'solid'
                && contrast(style.outlineColor, getComputedStyle(link.closest('.landing-end')).backgroundColor) >= 3;
        })()
        JS);

    $page->click('Las dos tarjetas habituales');

    // El punto de dentro, contra el relleno de la opción; y el relleno, contra la tarjeta.
    $page->assertScript('(() => {'.CONTRAST.<<<'JS'
            const style = getComputedStyle(document.querySelector('[data-demo-form] input:checked'));
            const colours = style.backgroundImage.match(/rgb\([^)]*\)/g);
            const [dot, fill] = [colours[0], colours.at(-1)];
            const card = getComputedStyle(document.querySelector('[data-demo-form] .hb-options')).backgroundColor;

            return contrast(dot, fill) >= 3 && contrast(fill, card) >= 3;
        })()
        JS);
})->with(['light', 'dark']);

test('RF-48: el ejemplo se puede repetir', function () {
    $page = openLanding();

    foreach (['Las dos tarjetas habituales', 'Ninguna me convence', 'También una tercera'] as $option) {
        $page->click($option);
        $page->click('[data-demo-send]');
        $page->click('[data-demo-again]');

        $page->assertScript(BOARD, WAITING)
            ->assertCount('[data-demo-form] input:checked', 0)
            ->assertDisabled('[data-demo-send]')
            ->assertSeeIn('[data-demo-tile]', 'Vence hoy');
        $page->assertScript('document.querySelector("[data-demo-status]").textContent', '');
    }
});

test('RF-48: sin animaciones si se han reducido', function (string $motion, bool $animated) {
    $page = openLanding(['reducedMotion' => $motion]);

    $page->click('Las dos tarjetas habituales');
    $page->script(<<<'JS'
        () => {
            // Todo lo que se llegue a mover, por poco que dure.
            window.moved = 0;
            const animate = Element.prototype.animate;
            Element.prototype.animate = function (...options) {
                window.moved++;

                return animate.apply(this, options);
            };
            for (const event of ['transitionstart', 'animationstart']) {
                document.addEventListener(event, (e) => window.moved += e.target.closest('.hb-key, [data-demo-tile]') ? 1 : 0);
            }
        }
        JS);
    $page->click('[data-demo-send]')->assertSee('En marcha.')->script(SETTLED);

    $page->assertScript(BOARD, 'done | 1,1,2 | Resuelto hoy | play,play');
    $page->assertScript('window.moved > 0', $animated);
})->with([
    'con animaciones' => ['no-preference', true],
    'reducidas' => ['reduce', false],
]);
