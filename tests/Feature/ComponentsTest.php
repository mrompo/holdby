<?php

use Illuminate\Support\Facades\View;
use Illuminate\View\ViewException;

// Piezas del sistema de diseño (resources/views/components/hb) y plantilla de página.

test('C10: un icono es decorativo', function () {
    $this->blade('<x-hb.icon name="plus" />')
        ->assertSee('class="hb-icon hb-icon--plus"', false)
        ->assertSee('aria-hidden="true"', false);
});

test('C10: cada nivel de botón tiene su aspecto', function (string $variant, string $class) {
    $this->blade('<x-hb.button :variant="$variant">Guardar</x-hb.button>', ['variant' => $variant])
        ->assertSee('type="button"', false)
        ->assertSee("class=\"hb-button {$class}\"", false)
        ->assertSee('Guardar');
})->with([
    ['primary', 'hb-button--primary'],
    ['secondary', 'hb-glass'],
    ['quiet', 'hb-button--quiet'],
    ['danger', 'hb-button--danger'],
]);

test('C10: un nivel de botón que no existe falla', function () {
    $this->blade('<x-hb.button variant="otro">Guardar</x-hb.button>');
})->throws(ViewException::class);

test('C10: un botón con dirección es un enlace', function () {
    $this->blade('<x-hb.button href="/entrar">Entrar</x-hb.button>')
        ->assertSee('<a class="hb-button hb-glass" href="/entrar">Entrar</a>', false);
});

test('C10: un botón solo con icono dice qué hace', function () {
    $this->blade('<x-hb.button icon="back" label="Volver" />')
        ->assertSee('aria-label="Volver"', false)
        ->assertSee('hb-button--icon', false)
        ->assertSee('hb-icon--back', false);
});

test('C10: la etiqueta y la ayuda van unidas a su campo', function () {
    $this->blade('<x-hb.field name="email" type="email" label="Correo" hint="El del trabajo" value="leo@norte.example" autocomplete="username" />')
        ->assertSee('<label class="hb-field__label" for="email">Correo</label>', false)
        ->assertSee('id="email"', false)
        ->assertSee('type="email"', false)
        ->assertSee('value="leo@norte.example"', false)
        ->assertSee('autocomplete="username"', false)
        ->assertSee('aria-describedby="email-hint"', false)
        ->assertSee('id="email-hint">El del trabajo', false)
        ->assertDontSee('aria-invalid', false);
});

test('C10: el error va unido a su campo, junto a la ayuda', function () {
    $this->blade('<x-hb.field name="email" label="Correo" hint="El del trabajo" error="Escribe tu correo." />')
        ->assertSee('aria-invalid="true"', false)
        ->assertSee('aria-describedby="email-hint email-error"', false)
        ->assertSee('id="email-error">Escribe tu correo.', false);
});

test('C10: con otro id, la etiqueta, la ayuda y el error siguen unidos al campo', function () {
    $this->blade('<x-hb.field name="email" id="invite-email" label="Correo" hint="El del trabajo" error="Escribe tu correo." aria-describedby="note" />')
        ->assertSee('for="invite-email"', false)
        ->assertSee('id="invite-email"', false)
        ->assertSee('name="email"', false)
        ->assertSee('aria-describedby="note invite-email-hint invite-email-error"', false)
        ->assertSee('id="invite-email-hint"', false)
        ->assertSee('id="invite-email-error"', false);
});

test('RNF-05: un campo de contraseña nunca devuelve lo escrito', function () {
    $this->blade('<x-hb.field name="password" type="password" label="Contraseña" value="secreta" />')
        ->assertSee('type="password"', false)
        ->assertDontSee('secreta');
    $this->blade('<x-hb.field name="password" type="PASSWORD" label="Contraseña" value="secreta" />')
        ->assertDontSee('secreta');
});

test('RNF-04: los componentes no ejecutan lo que escribe una persona', function () {
    $this->blade(
        '<x-hb.header :title="$text" /><x-hb.field name="x" label="X" :value="$text" :error="$text" /><x-hb.notice>{{ $text }}</x-hb.notice>',
        ['text' => '"><script>alert(1)</script>'],
    )->assertDontSee('<script>', false);
});

test('C10: la cabecera lleva el título de la página y omite lo que falta', function () {
    $this->blade('<x-hb.header title="Mis proyectos" subtitle="Hola, Leo" />')
        ->assertSee('<h1 class="hb-header__title">Mis proyectos</h1>', false)
        ->assertSee('Hola, Leo')
        ->assertDontSee('hb-header__text', false);
});

test('C10: la cabecera es siempre la baja, y la portada no la lleva', function () {
    $this->blade('<x-hb.header title="Mis proyectos" />')->assertDontSee('hb-header--large', false);
    $this->get('/')->assertDontSee('class="hb-header', false);
});

test('C10: un correo largo no ensancha la cabecera', function () {
    expect((string) file_get_contents(public_path('css/pages.css')))->toContain('.hb-header { overflow-wrap: anywhere; }');
});

test('C10: los menús marcan la página actual y su contador', function () {
    $this->blade(<<<'BLADE'
        <x-hb.side-nav user="Leo, del equipo">
            <x-hb.side-nav.link href="/a" icon="board" :count="4" current>Estado</x-hb.side-nav.link>
            <x-hb.side-nav.link href="/b" icon="list">Bloqueos</x-hb.side-nav.link>
        </x-hb.side-nav>
        BLADE)
        ->assertSeeInOrder(['aria-label="Principal"', 'href="/a"', 'aria-current="page"', 'Estado', '4', 'href="/b"', 'Bloqueos', 'Leo, del equipo'], false);

    $tabs = (string) $this->blade(<<<'BLADE'
        <x-hb.tab-bar>
            <x-hb.tab-bar.link href="/a" icon="board" current>Estado</x-hb.tab-bar.link>
            <x-hb.tab-bar.link href="/b" icon="list">Bloqueos</x-hb.tab-bar.link>
        </x-hb.tab-bar>
        BLADE);

    expect(substr_count($tabs, 'aria-current="page"'))->toBe(1)
        ->and($tabs)->toContain('aria-label="Principal"', 'Estado', 'Bloqueos');
});

test('C10: las barras colocan lo que reciben', function () {
    $this->blade('<x-hb.top-bar context="Organización Norte"><a href="/entrar">Entrar</a></x-hb.top-bar>')
        ->assertSeeInOrder(['hb-topbar hb-glass', 'hb-logo', 'aria-label="HoldBy"', 'Organización Norte', 'Entrar'], false);

    $this->blade('<x-hb.action-bar>Continuar</x-hb.action-bar>')
        ->assertSee('hb-actionbar hb-glass', false)
        ->assertSee('Continuar');
});

test('C10: un aviso se anuncia y no depende solo del color', function () {
    $this->blade('<x-hb.notice type="error">No hemos podido entrar.</x-hb.notice>')
        ->assertSee('role="alert"', false)
        ->assertSee('hb-icon--alert', false)
        ->assertSee('No hemos podido entrar.');

    $this->blade('<x-hb.notice>Has salido.</x-hb.notice>')
        ->assertSee('role="status"', false)
        ->assertSee('hb-icon--check', false)
        ->assertSee('Has salido.');
});

test('C10: una tarjeta agrupa lo que recibe y se puede unir a su título', function () {
    $this->blade('<x-hb.card aria-labelledby="status-title">En construcción</x-hb.card>')
        ->assertSee('<section class="hb-card" aria-labelledby="status-title">En construcción</section>', false);
});

test('C10: una lista vacía explica por qué', function () {
    $this->blade('<x-hb.empty-state>Todavía no hay nada.</x-hb.empty-state>')
        ->assertSee('<p class="hb-card">Todavía no hay nada.</p>', false);
});

test('C10: una página sin cuenta tiene título y un salto al contenido, y no lleva menús', function () {
    $this->blade('<x-page title="Entrar" description="Entra en HoldBy">Hola</x-page>')
        ->assertSee('<html lang="es" data-theme="light">', false)
        ->assertSee('<title>Entrar · HoldBy</title>', false)
        ->assertSee('content="Entra en HoldBy"', false)
        ->assertSeeInOrder(['href="#contenido"', 'id="contenido"', 'Hola'], false)
        ->assertDontSee('page-side', false)
        ->assertDontSee('page-tabs', false);
});

test('C10: una página con cuenta lleva el menú lateral y el del móvil', function () {
    $this->blade(<<<'BLADE'
        <x-page title="Mis proyectos">
            <x-slot:side>LATERAL</x-slot:side>
            <x-slot:tabs>MÓVIL</x-slot:tabs>
            Hola
        </x-page>
        BLADE)
        ->assertSee('page--account', false)
        ->assertSeeInOrder(['page-side', 'LATERAL', 'Hola', 'page-tabs', 'MÓVIL'], false);
});

test('C10: la recomendada solo lleva una etiqueta, sin marcarse', function () {
    $this->blade('<x-hb.options.option name="x" value="1" recommended>Sí</x-hb.options.option>')
        ->assertSee('Recomendada')
        ->assertSee('type="radio"', false)
        ->assertDontSee('checked', false);
    $this->blade('<x-hb.options.option name="x" value="2">No</x-hb.options.option>')->assertDontSee('Recomendada');
});

test('C10: dos copias de la tecla o del nombre con pausa no comparten identificadores', function () {
    $html = (string) $this->blade('<x-hb.key id="a" /><x-hb.key id="b" /><x-hb.wordmark pause id="c" /><x-hb.wordmark pause id="d" /><x-hb.wordmark />');
    preg_match_all('/ id="([^"]+)"/', $html, $ids);

    expect($ids[1])->toHaveCount(8)->toBe(array_unique($ids[1]));
});

test('C10: una tarjeta del tablero admite la espera como texto o como ranura', function () {
    $this->blade('<x-hb.tile title="Aviso" area="Legal" wait="Resuelto ayer" />')
        ->assertSee('<p class="hb-tile__wait">Resuelto ayer</p>', false);

    $this->blade('<x-hb.tile title="Aviso" area="Legal"><x-slot:wait data-marca>Vence hoy</x-slot:wait></x-hb.tile>')
        ->assertSee('<p class="hb-tile__wait" data-marca="data-marca">Vence hoy</p>', false);
});

test('C10: un campo con error siempre se anuncia como no válido', function () {
    $this->blade('<x-hb.field name="email" label="Correo" error="Escribe tu correo." aria-invalid="false" />')
        ->assertSee('aria-invalid="true"', false)
        ->assertDontSee('aria-invalid="false"', false);

    $this->blade('<x-hb.field name="email" label="Correo" aria-invalid="true" />')
        ->assertSee('aria-invalid="true"', false);
});

test('C10: un campo conserva la descripción de fuera aunque su id sea 0', function () {
    $this->blade('<x-hb.field name="email" label="Correo" hint="El del trabajo" aria-describedby="0" />')
        ->assertSee('aria-describedby="0 email-hint"', false);
});

test('C10: un desplegable empieza sin nada elegido y une la ayuda y el error a su campo', function () {
    $view = fn (string $selected, string $error): string => (string) $this->blade(
        '<x-hb.select name="leader" label="Líder" empty="Elige a una persona" :options="[7 => \'Leo\', 8 => \'Vera\']" :selected="$selected" hint="Solo uno." :error="$error" />',
        ['selected' => $selected, 'error' => $error],
    );

    expect($view('', ''))->toContain('<label class="hb-field__label" for="leader">Líder</label>', 'aria-describedby="leader-hint"', 'id="leader-hint">Solo uno.', '<option value="">Elige a una persona</option>')
        ->not->toContain('selected')->not->toContain('aria-invalid')
        ->and($view('8', 'Elige a otra.'))->toContain('<option value="8" selected>Vera</option>', 'aria-invalid="true"', 'aria-describedby="leader-hint leader-error"', 'id="leader-error">Elige a otra.');
});

test('C10: la ayuda de un grupo de casillas va unida a él, junto al error', function () {
    $this->blade('<x-hb.check-group legend="Miembros" name="members" :options="[1 => \'Leo\']" hint="Los que quieras." error="No vale." />')
        ->assertSee('aria-describedby="members-hint members-error"', false)
        ->assertSee('id="members-hint">Los que quieras.', false)
        ->assertSee('id="members-error">No vale.', false);
});

test('C14: el catálogo enseña todos los componentes y todos los iconos', function () {
    $shown = [];
    View::composer('components.hb.*', function (Illuminate\Contracts\View\View $view) use (&$shown): void {
        $shown[] = $view->name();
    });

    $catalogue = $this->get('/componentes')->assertOk();

    $components = array_map(
        fn (string $path): string => str_replace('/', '.', substr($path, strlen('resources/views/'), -strlen('.blade.php'))),
        array_keys(projectFiles('resources/views/components/hb/*.blade.php')),
    );

    expect($components)->not->toBeEmpty()
        ->and(array_values(array_diff($components, $shown)))->toBe([]);

    foreach (designSystemIcons() as $icon) {
        $catalogue->assertSee("hb-icon--{$icon}", false);
    }
});

test('C14: el catálogo no existe en producción', function () {
    $this->app->detectEnvironment(fn (): string => 'production');

    $this->get('/componentes')->assertNotFound();
});

test('C10: un texto de varias líneas se etiqueta y avisa como un campo', function () {
    $this->blade('<x-hb.textarea name="context" label="Contexto" hint="Lo justo" error="Falta escribir esto." :value="$text" maxlength="9" />', ['text' => '</textarea><script>alert(1)</script>'])
        ->assertSee('<label class="hb-field__label" for="context">Contexto</label>', false)
        ->assertSee('id="context"', false)->assertSee('name="context"', false)->assertSee('maxlength="9"', false)
        ->assertSee('aria-invalid="true"', false)
        ->assertSee('aria-describedby="context-hint context-error"', false)
        ->assertSee('id="context-hint">Lo justo', false)->assertSee('id="context-error">Falta escribir esto.', false)
        ->assertDontSee('<script>', false);
    $this->blade('<x-hb.textarea name="context" label="Contexto" />')->assertDontSee('aria-invalid', false)->assertDontSee('aria-describedby', false);
});

test('C10: un bloqueo en una lista enlaza a su página y se enseña como texto', function () {
    $this->blade('<x-hb.blocker href="/bloqueos/7" :title="$text" place="Pago" wait="Lo creó Leo" />', ['text' => '<b>La pantalla</b>'])
        ->assertSee('href="/bloqueos/7"', false)->assertSee('<b>La pantalla</b>')->assertSee('Pago')->assertSee('Lo creó Leo');
});

test('C10: un grupo de controles dice su nombre, su ayuda y su error', function () {
    $this->blade('<x-hb.field-group id="answer" label="¿Cómo se responde?" hint="Elige una" error="Falta elegir">Dentro</x-hb.field-group>')
        ->assertSee('role="group"', false)->assertSee('aria-labelledby="answer-label"', false)->assertSee('aria-describedby="answer-hint answer-error"', false)
        ->assertSee('id="answer-label">¿Cómo se responde?', false)->assertSee('id="answer-hint">Elige una', false)->assertSee('id="answer-error">Falta elegir', false)->assertSee('Dentro');
    $this->blade('<x-hb.field-group id="answer" label="Respuesta">Dentro</x-hb.field-group>')->assertDontSee('aria-describedby', false);
});
