<?php

// Las pantallas de proyectos en un navegador de verdad: el teclado y el móvil (RF-01).

use App\Infrastructure\Access\Person;
use App\Infrastructure\Projects\Project;

require_once __DIR__.'/../SignsIn.php';
require_once __DIR__.'/../Projects.php';

const NARROW = ['viewport' => ['width' => 360, 'height' => 740]];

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

test('RF-01: un proyecto se crea solo con el teclado', function () {
    $this->travelTo('2026-12-31 10:00:00 UTC');
    [$organization, $admin] = orgAdmin(admin: ['name' => 'Ada']);
    $leo = member($organization, ['name' => 'Leo']);
    $this->actingAs($admin);
    $page = visit('/configuracion/proyectos', NARROW);

    // Vacío: vuelve con el foco en el primer campo que falta.
    $page->keys('#name', 'Enter')->assertSee('Escribe el nombre del proyecto.')
        ->assertScript('document.activeElement.id', 'name');
    // Nombre; el primero de la lista, que es Ada, lidera; sin suplente; y Leo, la segunda casilla.
    $page->keys('#name', ['W', 'e', 'b', 'Tab'])->assertScript('document.activeElement.id', 'leader');
    $page->keys('#leader', ['ArrowDown', 'Tab'])->assertScript('document.activeElement.id', 'deputy');
    $page->keys('#deputy', 'Tab')->assertScript('document.activeElement.name', 'members[]');
    $page->keys('input[name="members[]"] >> nth=0', 'Tab');
    $page->keys('input[name="members[]"] >> nth=1', ['Space', 'Tab', 'Enter'])->assertSee('El proyecto se ha creado.');

    expect(rolesOf(Project::query()->sole()))->toBe([$admin->id => 'leader', $leo->id => 'member']);
});

test('RF-01: si el error está en los miembros, el foco va a su primera casilla', function () {
    $this->travelTo('2026-12-31 10:00:00 UTC');
    [$organization, $admin] = orgAdmin(admin: ['name' => 'Ada']);
    $this->actingAs($admin);

    visit('/configuracion/proyectos')->fill('#name', 'Web')->select('#leader', (string) $admin->id)->check('input[name="members[]"]')->press('Crear proyecto')
        ->assertSee('Quien lo lidera o lo suple no se marca también como miembro.')
        ->assertScript('document.activeElement.name', 'members[]');
});

test('RF-01: las pantallas de proyectos caben en un móvil, también con nombres larguísimos', function () {
    $this->travelTo('2026-12-31 10:00:00 UTC');
    [$organization, $admin] = orgAdmin();
    $long = member($organization, ['name' => str_repeat('Larguísimo', 10)], activated: false);
    $project = project($admin, $long, $admin, name: str_repeat('Proyecto', 31));
    $this->actingAs($admin);

    foreach (['/configuracion/proyectos', "/configuracion/proyectos/{$project->id}", "/personas/{$long->id}", '/proyectos', "/proyectos/{$project->id}", '/configuracion'] as $url) {
        visit($url, NARROW)->assertScript(FITS)->assertNoJavaScriptErrors();
    }
});

test('RF-01: el líder añade a un miembro solo con el teclado', function () {
    $this->travelTo('2026-12-31 10:00:00 UTC');
    [$organization, $admin] = orgAdmin(admin: ['name' => 'Ada']);
    [$ana, $leo] = [member($organization, ['name' => 'Ana']), member($organization, ['name' => 'Leo'])];
    area($organization, str_repeat('Área larguísima ', 6), $leo);
    $project = project($admin, $ana, members: [$admin]);
    $this->actingAs($ana);
    $page = visit("/proyectos/{$project->id}", NARROW);

    // Cerrado al llegar. Sin elegir a nadie, vuelve abierto y con el foco en el campo.
    $page->assertScript('document.querySelector("#person").checkVisibility()', false)
        ->keys('details > summary', 'Enter')->assertScript(FITS)
        ->keys('#person', 'Tab')->assertScript('document.activeElement.textContent', 'Añadir al proyecto')
        ->keys('main form > button', 'Enter')->assertSee('Elige a quién añadir.')
        ->assertScript('document.activeElement.id', 'person')->assertScript(FITS);
    $page->keys('#person', 'ArrowDown')->keys('main form > button', 'Enter')->assertSee('Leo ya está en el proyecto.')->assertScript(FITS);

    expect(rolesOf($project))->toBe([$admin->id => 'member', $ana->id => 'leader', $leo->id => 'member']);
});

test('RF-01: la barra del móvil no tapa el campo que hay que corregir', function (int $height) {
    $this->travelTo('2026-12-31 10:00:00 UTC');
    [$organization, $admin] = orgAdmin(admin: ['name' => 'Ada']);
    member($organization, ['name' => 'Ana']);
    $project = project($admin, $admin);
    $this->actingAs($admin);

    visit("/proyectos/{$project->id}", ['viewport' => ['width' => 360, 'height' => $height]])
        ->keys('details > summary', 'Enter')->keys('main form > button', 'Enter')->assertSee('Elige a quién añadir.')
        ->assertScript('document.activeElement.id', 'person')
        ->assertScript(<<<'JS'
            (() => {
                const bar = document.querySelector('.page-tabs').getBoundingClientRect().top;
                const error = document.getElementById(document.activeElement.getAttribute('aria-describedby').split(' ').at(-1));

                return [document.activeElement, error].every((element) => element.getBoundingClientRect().bottom <= bar);
            })()
            JS);
})->with([740, 700, 660, 620]);

test('RF-01: dos personas iguales con un correo larguísimo caben en un móvil', function () {
    $this->travelTo('2026-12-31 10:00:00 UTC');
    [$organization, $admin] = orgAdmin(admin: ['name' => 'Ada']);
    $long = str_repeat('larguisimo', 6).'@'.str_repeat('tienda', 10).'.example';
    [$one, $two] = [member($organization, ['name' => 'Mar', 'email' => "uno.{$long}"]), member($organization, ['name' => 'Mar', 'email' => "dos.{$long}"])];
    $project = project($admin, $admin);
    $this->actingAs($admin);

    visit("/proyectos/{$project->id}", NARROW)->keys('details > summary', 'Enter')->assertScript(FITS)
        ->select('#person', (string) $two->id)->assertScript(FITS)
        ->assertScript('document.querySelector("#person").selectedOptions[0].textContent.trim()', "Mar, dos.{$long} (sin área)")
        ->press('Añadir al proyecto')->assertSee('Mar ya está en el proyecto.')->assertScript(FITS);

    expect(rolesOf($project))->toBe([$admin->id => 'leader', $two->id => 'member']);
});

test('RF-01: en un móvil se lee entero a quién se ha elegido', function (string $screen) {
    $this->travelTo('2026-12-31 10:00:00 UTC');
    [$organization, $admin] = orgAdmin(admin: ['name' => 'Ada']);
    $people = array_map(
        fn (string $email): Person => member($organization, ['name' => 'Nombre bastante largo de Mar', 'email' => "{$email}.larguisimo@tienda.example"]),
        ['uno', 'dos'],
    );
    $project = project($admin, $admin);
    $this->actingAs($admin);
    [$url, $fields] = $screen === 'al añadir' ? ["/proyectos/{$project->id}", ['person']] : ["/configuracion/proyectos/{$project->id}", ['leader', 'deputy']];
    $page = visit($url, NARROW);

    if ($screen === 'al añadir') {
        $page->keys('details > summary', 'Enter');
    }

    foreach ($fields as $field) {
        // Un desplegable no dice si corta su texto: se mide el mismo texto suelto, con su letra y su ancho.
        $page->select("#{$field}", (string) $people[1]->id)->assertScript(FITS)->assertScript(<<<JS
            (() => {
                const select = document.getElementById('{$field}'), style = getComputedStyle(select), copy = document.createElement('div');
                copy.textContent = select.selectedOptions[0].textContent.trim();
                copy.style.cssText = `font: \${style.font}; letter-spacing: \${style.letterSpacing}; line-height: \${style.lineHeight}; overflow-wrap: anywhere;`;
                copy.style.width = `\${select.clientWidth - parseFloat(style.paddingLeft) - parseFloat(style.paddingRight)}px`;
                document.body.append(copy);
                const needed = copy.getBoundingClientRect().height;
                copy.remove();

                return style.whiteSpace !== 'nowrap' && select.clientHeight - parseFloat(style.paddingTop) - parseFloat(style.paddingBottom) >= needed - 1;
            })()
            JS);
    }
})->with(['al añadir', 'al cambiar el proyecto']);
