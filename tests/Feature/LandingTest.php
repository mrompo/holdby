<?php

// La portada (RF-48): lo que se comprueba en la página que sale del servidor. Lo que hace el ejemplo y cómo se
// ve se prueba en un navegador, en tests/Browser.

use App\Domain\Blockers\AnswerOption;
use Dom\Element;
use Dom\HTMLDocument;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/../SignsIn.php';
require_once __DIR__.'/../Projects.php';
require_once __DIR__.'/../Blockers.php';

function landingDocument(string $html): HTMLDocument
{
    return HTMLDocument::createFromString($html, LIBXML_NOERROR);
}

/** @return list<string> El texto de cada enlace y botón de la página. */
function landingActions(HTMLDocument $page): array
{
    return array_values(array_map(
        fn (Element $action): string => trim($action->textContent),
        iterator_to_array($page->querySelectorAll('a, button')),
    ));
}

test('RF-48: la portada no enseña bloqueos reales', function () {
    [$organization, $admin] = orgAdmin('Organización Poniente', ['name' => 'Olga Ejemplo']);
    $person = member($organization, ['name' => 'Ruy Ejemplo', 'email' => 'ruy@poniente.example']);
    area($organization, 'Atención al cliente', $person, $admin);
    $feature = feature(project($admin, $person, name: 'Reformas de Poniente'), 'Cambio de cristales', taskUrl: 'https://tareas.example/88');
    blocker($person, $feature, [
        'stopped' => 'El presupuesto del ventanal', 'decision' => '¿Doble o triple?', 'context' => 'El triple tarda un mes.',
        'consequence' => 'La obra se detiene.', 'options' => [new AnswerOption('Doble vidrio', true), new AnswerOption('Triple vidrio', false)],
    ]);

    foreach ([null, $person] as $visitor) {
        $visitor === null ?: asPerson($this, $visitor);

        $page = (string) $this->get('/')->assertOk()->getContent();

        expect($page)->toContain('App de reservas', 'Qué tarjetas se admiten');

        foreach (['Poniente', 'Atención al cliente', 'Olga', 'olga', 'Ruy', 'ruy@', $admin->email, 'cristales', 'tareas.example', 'ventanal', 'Doble', 'Triple', 'triple', 'La obra se detiene'] as $real) {
            expect($page)->not->toContain($real);
        }
    }
});

test('RF-48: la portada dice qué falta', function () {
    $this->get('/')->assertOk()
        ->assertSee('En construcción: ya se pueden crear y corregir bloqueos, pero todavía no se pueden aprobar ni responder.')
        ->assertSee('¿No tienes cuenta? Pídesela a quien administra tu organización.');
});

test('RF-48: con la sesión abierta no se ofrece entrar', function (Closure $visitor, string $landing) {
    $this->actingAs($visitor());

    $page = landingDocument((string) $this->get('/')->assertOk()->getContent());

    foreach (['.hb-topbar', '.landing-hero', '.landing-end'] as $place) {
        $open = array_filter(
            iterator_to_array($page->querySelectorAll("{$place} a")),
            fn (Element $link): bool => trim($link->textContent) === 'Abrir HoldBy',
        );

        expect($open)->toHaveCount(1, $place)
            ->and(array_values($open)[0]->getAttribute('href'))->toBe(route($landing));
    }

    expect(landingActions($page))->not->toContain('Entrar')->not->toContain('Entrar en HoldBy')
        ->and($page->body->textContent)->not->toContain('¿No tienes cuenta?');
})->with([
    'alguien de una organización' => [fn () => person(), 'projects'],
    'quien administra HoldBy' => [fn () => holdByAdmin(), 'organizations'],
]);

test('RF-48: sin sesión, se entra desde la barra, la apertura y el cierre', function () {
    $page = landingDocument((string) $this->get('/')->getContent());

    foreach (['.hb-topbar' => 'Entrar', '.landing-hero' => 'Entrar', '.landing-end' => 'Entrar en HoldBy'] as $place => $text) {
        $links = array_filter(
            iterator_to_array($page->querySelectorAll("{$place} a")),
            fn (Element $link): bool => trim($link->textContent) === $text,
        );

        expect($links)->toHaveCount(1, $place)
            ->and(array_values($links)[0]->getAttribute('href'))->toBe(route('login'));
    }
});

test('RF-47: el logotipo de la portada lleva al inicio de cada persona', function () {
    $logos = fn (): array => array_values(array_map(
        fn (Element $logo): ?string => $logo->getAttribute('href'),
        iterator_to_array(landingDocument((string) $this->get('/')->getContent())->querySelectorAll('a.hb-logo')),
    ));

    // El de la barra y el del pie.
    expect($logos())->toBe([route('home'), route('home')]);

    $this->actingAs(person());

    expect($logos())->toBe([route('projects'), route('projects')]);
});

test('CA-170: la página sale sin ninguna opción marcada y con el envío desactivado', function () {
    $page = landingDocument((string) $this->get('/')->getContent());
    $options = $page->querySelectorAll('[data-demo-form] input[type="radio"]');

    expect($options)->toHaveCount(3)
        ->and($page->querySelectorAll('[data-demo-form] input[checked]'))->toHaveCount(0)
        ->and($page->querySelector('[data-demo-send]')->hasAttribute('disabled'))->toBeTrue()
        ->and($page->querySelector('[data-demo-form]')->hasAttribute('hidden'))->toBeTrue();
});

test('C10: la portada lleva sus textos, su título y su descripción', function () {
    $this->get('/')
        ->assertSee('<title>Mira qué está en pausa y quién le da al play · HoldBy</title>', false)
        ->assertSee('content="HoldBy enseña a toda la organización qué trabajo está parado, qué área puede desbloquearlo y qué pasará si no llega a tiempo."', false)
        ->assertSeeInOrder([
            'Está en pausa.', 'Mira quién le da al play.',
            'HoldBy enseña qué trabajo está parado, qué área puede desbloquearlo y qué pasará si no llega a tiempo.',
            'Ver cómo funciona',
            'App de reservas', 'Lo que ve toda la organización',
            'Esperando', 'Qué tarjetas se admiten', 'Producto', 'Espera desde hace 2 días',
            'Textos de la app en francés', 'Traducción', 'Espera desde hace 7 días',
            'En revisión', 'Pantalla de pago rechazado', 'Diseño', 'El equipo lo está corrigiendo',
            'Resuelto', 'Texto del correo de aviso', 'Comunicación', 'Resuelto ayer',
            'Lo que recibe Producto', '¿Qué tarjetas admitimos?',
            'Producto puede elegir las dos tarjetas habituales, añadir una tercera o pedir que se corrija la petición.',
            'Las dos tarjetas habituales', 'Recomendada', 'También una tercera', 'Ninguna me convence', 'Elige una opción',
            'Volver a empezar',
            'Ejemplo inventado. El tablero enseña áreas, nunca nombres de personas.',
            'De la pausa al play',
            'El equipo cuenta qué falta', 'Con palabras de todos: qué está parado, qué opciones hay y qué pasa si no llega.',
            'Qué falta', 'Si no llega', 'El pago con tarjeta se para',
            'El líder decide a quién se envía', 'Elige el área, la persona y la fecha. Hasta entonces no sale del equipo.',
            'Fecha límite', 'Miércoles 20',
            'El área responde', 'Llega un correo, se entra y se elige. También se puede decir «no me corresponde».',
            'Hace falta tu respuesta', 'Antes del miércoles 20',
            'Toda la organización lo ve', 'Callar no es aceptar: si el plazo termina sin respuesta, queda sin resolver y a la vista.',
            'Qué hacer con los datos antiguos', 'Sin resolver',
            'Se entiende sin trabajar en desarrollo',
            'Así lo apunta el equipo', 'Blocker #12: definir los brands del gateway. Bloquea la PR de checkout.',
            'Así se lee en HoldBy', 'Producto tiene que decidir qué tarjetas se admiten. Si no llega, el pago con tarjeta se para.',
            'Mira qué está parado y quién puede desbloquearlo',
            'Ver el código en GitHub',
        ]);
});

test('CA-174: la portada no pide el modo claro, y solo ella carga sus estilos', function () {
    $landing = landingDocument((string) $this->get('/')->getContent());
    $login = (string) $this->get('/entrar')->getContent();

    expect($landing->documentElement->hasAttribute('data-theme'))->toBeFalse()
        ->and($landing->querySelectorAll('link[href*="/css/portada.css"]'))->toHaveCount(1)
        ->and($landing->querySelectorAll('script[src*="/js/portada.js"]'))->toHaveCount(1)
        ->and($login)->not->toContain('portada.css')->not->toContain('portada.js');
});

test('RNF-11: una visita sin cuenta a la portada no guarda sesión', function () {
    config(['session.driver' => 'database']);
    app('session')->forgetDrivers();

    foreach (range(1, 5) as $visit) {
        expect($this->get('/')->assertOk()->assertSee('Entrar')->headers->getCookies())->toBe([]);
    }

    expect(DB::table('sessions')->count())->toBe(0);
});

test('RNF-11: la portada sigue reconociendo a quien ha entrado', function () {
    person();
    $browser = device($this);
    $browser('POST', '/entrar/password', credentials())->assertRedirect('/proyectos');

    $browser('GET', '/')->assertOk()->assertSee('Abrir HoldBy');

    $browser('GET', '/proyectos')->assertOk();
    expect(DB::table('sessions')->count())->toBe(1);
});

test('RNF-11: después de la portada se puede entrar', function () {
    person();
    // Con la protección de los formularios puesta, que en las pruebas Laravel apaga.
    $this->app->detectEnvironment(fn (): string => 'local');
    $browser = device($this);
    $browser('GET', '/')->assertOk();

    $form = landingDocument((string) $browser('GET', '/entrar')->getContent());
    $token = $form->querySelector('[name="_token"]')->getAttribute('value');

    $browser('POST', '/entrar/password', ['_token' => $token, ...credentials()])->assertRedirect('/proyectos');
    $browser('GET', '/proyectos')->assertOk();
});
