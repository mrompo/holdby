<?php

// El formulario de un bloqueo y su página en un navegador de verdad: el teclado, el móvil y los fallos (RF-05).

use App\Http\LivewireRoutes;
use App\Infrastructure\Blockers\Blocker;
use App\Infrastructure\Features\Feature;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

use function Amp\delay;

require_once __DIR__.'/../SignsIn.php';
require_once __DIR__.'/../Projects.php';
require_once __DIR__.'/../Blockers.php';
require_once __DIR__.'/../Screens.php';

beforeEach(function () {
    $this->travelTo('2026-12-31 10:00:00 UTC');
    [$this->organization, $this->admin] = orgAdmin();
    $this->ana = member($this->organization, ['name' => 'Ana']);
    $this->project = project($this->admin, $this->ana);
    $this->url = "/proyectos/{$this->project->id}/bloqueos/nuevo";
    $this->actingAs($this->ana);
});

const NEXT = 'main button[type=submit]';

/** Lo que tiene el foco, o la página si aún no lo tiene nada: las teclas van ahí, como las de una persona. */
const IN_FOCUS = ':focus, body:not(:has(:focus))';

/** Llega a un control solo con el tabulador. */
function tabTo(mixed $page, string $control): mixed
{
    $reached = 'document.activeElement.matches('.json_encode($control).')';

    for ($presses = 0; $presses < 40 && $page->script($reached) !== true; $presses++) {
        $page->keys(IN_FOCUS, 'Tab');
    }

    return $page->assertScript($reached);
}

/** Rellena los dos primeros pasos y deja el formulario en el resumen. */
function upToSummary(mixed $page): mixed
{
    return $page->select('#featureId', 'Pago con tarjeta')->fill('#stopped', 'La pantalla de pago')->fill('#consequence', 'El pago se retrasa')->press('Siguiente')
        ->assertSee('Paso 2 de 3')->fill('#decision', '¿Qué tarjetas?')->fill('#context', 'Cada una cuesta distinto')->click('Con texto libre')->press('Siguiente')
        ->assertSee('Paso 3 de 3');
}

test('RF-05: un bloqueo se crea solo con el teclado, con su feature', function () {
    $focus = 'document.activeElement.id';
    $page = visit($this->url, NARROW);

    // Vacío: dice lo que falta y lleva al primero.
    $page->keys('#stopped', 'Enter')->assertSee('Falta escribir esto.')->assertScript($focus, 'featureId');
    // Una feature nueva, sin salir. «Intro» en su nombre la crea a ella, y no pasa de paso.
    $page->keys('#featureId', 'Tab')->assertScript('document.activeElement.textContent.trim()', 'Crear una feature nueva');
    $page->keys('button:has-text("Crear una feature nueva")', 'Enter')->assertSee('Crear y elegir')->assertScript($focus, 'newFeature-name');
    $page->keys('#newFeature-name', ['W', 'e', 'b', 'Enter'])->assertDontSee('Crear y elegir')->assertScript($focus, 'featureId')
        ->assertScript('document.querySelector("#featureId").selectedOptions[0].textContent.trim()', 'Web');
    $page->keys('#stopped', ['P', 'a', 'g', 'o', 'Tab'])->assertScript($focus, 'consequence');
    // En un texto de varias líneas, «Intro» es otra línea.
    $page->keys('#consequence', ['A', 'Enter', 'B', 'Tab'])->assertScript('document.activeElement.matches("main button[type=submit]")')->keys(NEXT, 'Enter')->assertSee('Paso 2 de 3')->assertScript($focus, 'step-title');
    $page->keys('#decision', ['C', 'Tab'])->keys('#context', ['D', 'Tab'])->assertScript($focus, 'answerType-options');
    $page->keys('#answerType-options', 'Space')->assertSee('De dos a cinco')->assertScript($focus, 'answerType-options');
    $page->keys('button:has-text("Añadir otra opción")', 'Enter')->assertScript($focus, 'option-2');
    $page->keys('button:has-text("Quitar la opción 3")', 'Enter')->assertDontSee('Opción 3')->assertScript($focus, 'options')
        ->assertScript('document.getElementById(document.activeElement.getAttribute("aria-labelledby")).textContent', 'Opciones');
    $page->keys('#options', 'Tab')->assertScript($focus, 'option-0')->keys('#option-0', ['S', 'Tab'])->assertScript('document.activeElement.type', 'checkbox')->keys('main input[type=checkbox] >> nth=0', 'Space')->keys('#option-1', ['N', 'Enter'])->assertSee('Paso 3 de 3')->assertScript($focus, 'step-title');
    $page->keys(NEXT, 'Enter')->assertSee('El bloqueo se ha enviado y queda por aprobar.')->assertNoJavaScriptErrors();

    $blocker = Blocker::query()->sole();
    expect($blocker->feature->name)->toBe('Web')->and($blocker->consequence)->toBe("A\nB")
        ->and($blocker->options->map(fn ($option): array => [$option->text, $option->is_recommended])->all())->toBe([['S', true], ['N', false]]);
});

test('RF-05: pulsar «Enviar» dos veces seguidas crea un solo bloqueo', function () {
    feature($this->project);
    $page = upToSummary(visit($this->url));
    $page->script('(() => { const send = document.querySelector("main button[type=submit]"); send.click(); send.click(); })()');
    $page->assertSee('Historial');

    expect(Blocker::query()->count())->toBe(1);
});

test('RF-05: las pantallas de bloqueos y features caben en un móvil, vacías, con errores y con textos larguísimos', function () {
    $home = "/proyectos/{$this->project->id}";
    $long = str_repeat('Larguísimo', 12);
    visit($home, NARROW)->assertSee('No hay ningún bloqueo por aprobar.')->assertScript(FITS);
    visit("{$home}/features/nueva", NARROW)->assertScript(FITS)->press('Crear feature')->assertSee('No se ha guardado')->assertScript('document.activeElement.id', 'name')->assertScript(FITS);
    visit($this->url, NARROW)->assertScript(FITS)->press('Siguiente')->assertSee('Falta algo.')->assertScript(FITS)
        ->press('Crear una feature nueva')->assertSee('Crear y elegir')->assertScript(FITS);

    $feature = feature($this->project, mb_substr(str_repeat($long, 5), 0, 512), '2027-02-15', 'https://tareas.example/'.str_repeat('a', 300));
    $page = visit($this->url, NARROW)->select('#featureId', (string) $feature->id)->fill('#stopped', mb_substr($long, 0, 120))->fill('#consequence', str_repeat($long, 5))->press('Siguiente')
        ->assertSee('Paso 2 de 3')->fill('#decision', $long)->fill('#context', $long)->click('Eligiendo una opción')->assertSee('Opción 1')->press('Siguiente')
        ->assertSee('Falta algo.')->assertScript('document.activeElement.id', 'option-0')->assertScript(FITS);
    $page->fill('#option-0', $long)->fill('#option-1', 'No')->press('Siguiente')->assertSee('Paso 3 de 3')->assertScript(FITS)
        ->press('Enviar')->assertSee('Historial')->assertScript(FITS)->assertNoJavaScriptErrors();

    foreach ([$home, "/features/{$feature->id}"] as $url) {
        visit($url, NARROW)->assertScript(FITS)->assertNoJavaScriptErrors();
    }
});

test('RNF-04: el código que se escribe en un bloqueo no se ejecuta en ningún paso', function () {
    $code = '<img src=x onerror="window.broken = true"><script>window.broken = true</script>{{ 7*7 }}';
    feature($this->project, 'Pago con tarjeta');
    $page = visit($this->url)->select('#featureId', 'Pago con tarjeta')->fill('#stopped', substr($code, 0, 41))->fill('#consequence', $code)->press('Siguiente')
        ->assertSee('Paso 2 de 3')->fill('#decision', $code)->fill('#context', $code)->click('Eligiendo una opción')->assertSee('Opción 1')
        ->fill('#option-0', $code)->fill('#option-1', 'No')->press('Siguiente')->assertSee('Paso 3 de 3')
        ->assertSee($code)->assertScript('window.broken === undefined')->press('Enviar')->assertSee('Historial')
        ->assertSee($code)->assertScript('window.broken === undefined');

    expect(Blocker::query()->sole()->context)->toBe($code);
    visit("/proyectos/{$this->project->id}")->assertSee('Por aprobar')->assertScript('window.broken === undefined');
});

test('RF-05: si falla la red o algo del servidor, se dice en español y no se pierde lo escrito', function (string $answer, string $message) {
    feature($this->project);
    $page = visit($this->url)->select('#featureId', 'Pago con tarjeta')->fill('#stopped', 'La pantalla de pago')->fill('#consequence', 'Se retrasa');
    $page->script("(() => { window.kept = window.fetch; window.fetch = {$answer}; })()");
    $page->press('Siguiente')->assertSee($message)->assertValue('#stopped', 'La pantalla de pago')->assertSee('Paso 1 de 3');
    // Al volver la red, sigue donde estaba.
    $page->script('(() => { window.fetch = window.kept; })()');
    $page->press('Siguiente')->assertSee('Paso 2 de 3')->assertDontSee($message);
})->with([
    'sin red' => ['() => Promise.reject(new TypeError("Failed to fetch"))', 'No se ha podido conectar.'],
    'la página ha caducado' => ['async () => new Response("", { status: 419 })', 'La página ha caducado'],
    'un fallo' => ['async () => new Response("<h1>Server Error</h1>", { status: 500 })', 'Algo ha fallado'],
    'un corte a mitad de la respuesta' => ['async () => new Response(new ReadableStream({ start(stream) { stream.enqueue(new TextEncoder().encode("{")); setTimeout(() => stream.error(new TypeError("network error")), 50); } }), { status: 200 })', 'Algo ha fallado'],
]);

test('RF-05: al fallar el envío, el aviso se lee entero en un móvil y el foco va a él', function () {
    feature($this->project);
    // Un resumen más largo que la pantalla: al enviar, el aviso queda arriba y hay que subir hasta él.
    $page = visit($this->url, NARROW)->select('#featureId', 'Pago con tarjeta')->fill('#stopped', 'La pantalla de pago')->fill('#consequence', 'El pago se retrasa')->press('Siguiente')
        ->assertSee('Paso 2 de 3')->fill('#decision', '¿Qué tarjetas?')->fill('#context', str_repeat('Una frase larga. ', 60))->click('Con texto libre')->press('Siguiente')->assertSee('Paso 3 de 3')
        // El foco llega al título un poco después que el paso. Si se envía antes, se lo quita al aviso.
        ->assertScript('document.activeElement.id', 'step-title');
    $page->script('(() => { window.fetch = () => Promise.reject(new TypeError("Failed to fetch")); })()');

    $page->keys(NEXT, 'Enter')->assertSee('No se ha podido conectar.')->assertScript(READS_FAILURE)
        ->assertScript('document.activeElement.hasAttribute("data-form-failure")');
});

test('RF-05: al fallar el envío, el foco sigue en el campo de quien lo envió desde él', function () {
    feature($this->project);
    $page = visit($this->url)->select('#featureId', 'Pago con tarjeta')->fill('#stopped', 'La pantalla de pago')->fill('#consequence', 'El pago se retrasa');
    $page->script('(() => { window.fetch = () => Promise.reject(new TypeError("Failed to fetch")); })()');

    $page->keys('#stopped', 'Enter')->assertSee('No se ha podido conectar.')->assertScript('document.activeElement.id', 'stopped');
});

test('RF-05: si la sesión se ha cerrado, se avisa antes de ir a la entrada y no se pierde lo escrito', function () {
    feature($this->project);
    $page = upToSummary(visit($this->url));
    auth()->logout();
    session()->invalidate();

    $page->press('Enviar')->assertSee('no se ha guardado nada.')->assertSee('La pantalla de pago')->assertPathIs($this->url);
    expect(Blocker::query()->count())->toBe(0);
});

test('RF-05: el formulario funciona con la versión de Livewire para políticas de contenido estrictas', function () {
    config(['livewire.csp_safe' => true]);
    feature($this->project);
    $page = visit($this->url)->press('Crear una feature nueva')->assertSee('Crear y elegir')->press('Cancelar')->assertDontSee('Crear y elegir')
        ->select('#featureId', 'Pago con tarjeta')->fill('#stopped', 'La pantalla')->fill('#consequence', 'Se retrasa')->press('Siguiente')
        ->assertSee('Paso 2 de 3')->fill('#decision', 'Qué')->fill('#context', 'Esto')->click('Eligiendo una opción')->assertSee('Opción 1')
        ->press('Añadir otra opción')->assertSee('Opción 3')->press('Quitar la opción 3')->assertDontSee('Opción 3')
        ->fill('#option-0', 'Sí')->fill('#option-1', 'No')->press('Siguiente')->assertSee('Paso 3 de 3')
        ->press('Cambiar qué está parado')->assertSee('Paso 1 de 3')->press('Siguiente')->assertSee('Paso 2 de 3')->press('Siguiente')->assertSee('Paso 3 de 3')
        ->press('Enviar')->assertSee('Historial')->assertNoJavaScriptErrors();

    expect(Blocker::query()->count())->toBe(1);
});

test('RF-05: al quitar una opción, las de después suben con lo que tenían escrito', function () {
    feature($this->project);
    $page = visit($this->url)->select('#featureId', 'Pago con tarjeta')->fill('#stopped', 'La pantalla')->fill('#consequence', 'Se retrasa')->press('Siguiente')
        ->assertSee('Paso 2 de 3')->click('Eligiendo una opción')->assertSee('Opción 1')->press('Añadir otra opción')->assertSee('Opción 3')
        ->fill('#option-0', 'Una')->fill('#option-1', 'Dos')->fill('#option-2', 'Tres')->check('main input[type=checkbox] >> nth=2')
        ->press('Quitar la opción 1')->assertDontSee('Opción 3')->assertValue('#option-0', 'Dos')->assertValue('#option-1', 'Tres');

    $page->assertScript('[...document.querySelectorAll("main input[type=checkbox]")].map((box) => box.checked).join()', 'false,true');
});

test('RF-05: quien sale del proyecto con el formulario abierto lo lee y no crea nada', function () {
    feature($this->project);
    $page = upToSummary(visit($this->url));
    DB::table('model_has_roles')->where('model_id', $this->ana->id)->delete();

    $page->press('Enviar')->assertSee('Ya no tienes permiso para crear ni corregir bloqueos en este proyecto.')->assertSee('La pantalla de pago');
    expect(Blocker::query()->count())->toBe(0)->and(Feature::query()->count())->toBe(1);
});

test('RF-05: el foco no se le quita a quien ya está escribiendo en otro campo', function () {
    feature($this->project);
    $page = visit($this->url);
    $page->script('window.Livewire.dispatch("focus-field", { id: "stopped" })');
    $page->assertScript('document.activeElement.id', 'stopped');

    // Llega la respuesta, y antes de mover el foco la persona ya ha entrado en otro.
    $moved = $page->script(<<<'JS'
    new Promise((resolve) => {
        window.Livewire.dispatch('focus-field', { id: 'stopped' });
        document.getElementById('consequence').focus();
        setTimeout(() => resolve(document.activeElement.id), 300);
    })
    JS);
    expect($moved)->toBe('consequence');
});

/** Lo que responde el servidor llega tarde. Lo que se pide sale enseguida, como con una red lenta de verdad. */
function slowly(mixed $page, int $milliseconds = 500): mixed
{
    $page->script("(() => { const real = window.fetch; window.fetch = async (...request) => { const response = await real(...request); await new Promise((done) => setTimeout(done, {$milliseconds})); return response; }; })()");

    return $page;
}

/** El segundo paso, con tres opciones escritas. */
function withOptions(mixed $page): mixed
{
    return $page->select('#featureId', 'Pago con tarjeta')->fill('#stopped', 'La pantalla')->fill('#consequence', 'Se retrasa')->press('Siguiente')
        ->assertSee('Paso 2 de 3')->click('Eligiendo una opción')->assertSee('Opción 1')->press('Añadir otra opción')->assertSee('Opción 3')
        ->fill('#option-0', 'Una')->fill('#option-1', 'Dos')->fill('#option-2', 'Tres');
}

test('RF-05: el formulario no se usa hasta que carga', function (bool $correcting) {
    $feature = feature($this->project);
    $url = $correcting ? '/bloqueos/'.blocker($this->ana, $feature)->id.'/corregir' : $this->url;
    // Desde otra página, que no lo carga: si no, el navegador ya tendría el guion de Livewire.
    $page = visit("/proyectos/{$this->project->id}")->assertSee('Por aprobar');
    $slow = new class
    {
        public function handle(Request $request, Closure $next): mixed
        {
            if ($request->routeIs(LivewireRoutes::SCRIPT) || str_contains($request->path(), 'livewire') && $request->isMethod('get')) {
                delay(1.5);
            }

            return $next($request);
        }
    };
    app()->instance('slow-script', $slow);
    app(Kernel::class)->prependMiddleware('slow-script');
    $page->script('void setTimeout(() => { location.href = "'.$url.'"; }, 0)');

    $page->assertSee('El formulario se está cargando.')->assertScript('document.getElementById("stopped").matches(":disabled")', true)
        ->assertScript('document.querySelector("main button[type=submit]").matches(":disabled")', true);
    // Ni siquiera cuando Livewire ha llegado pero aún no ha preparado el formulario.
    $page->script('document.addEventListener("livewire:initializing", () => { window.tooSoon = !document.getElementById("stopped").matches(":disabled"); })');
    $page->assertDontSee('El formulario se está cargando.')->assertScript('document.getElementById("stopped").matches(":disabled")', false)
        ->assertScript('window.tooSoon', false)
        ->select('#featureId', 'Pago con tarjeta')->fill('#stopped', 'La pantalla')->fill('#consequence', 'Se retrasa')->press('Siguiente')->assertSee('Paso 2 de 3');
})->with(['al crear' => false, 'al corregir' => true]);

test('RF-05: con la red lenta no se pierde ni se descoloca lo escrito', function (Closure $prepare, string $button, string $field, string $arrived, array $values) {
    feature($this->project);
    $page = slowly($prepare(visit($this->url)));

    $page->press($button)->click($field)->keys($field, 'End')
        // Tarda más en escribirse que en llegar la respuesta.
        ->typeSlowly($field, ' y algo más', 90)->assertSee($arrived)->assertScript('document.activeElement.id', ltrim($field, '#'));
    foreach ($values as $id => $value) {
        $page->assertValue($id, $value);
    }
})->with([
    'al añadir una opción' => [fn ($page) => withOptions($page), 'Añadir otra opción', '#option-0', 'Opción 4', ['#option-0' => 'Una y algo más', '#option-1' => 'Dos', '#option-3' => '']],
    'al crear una feature' => [
        fn ($page) => $page->fill('#stopped', 'La pantalla')->press('Crear una feature nueva')->assertSee('Crear y elegir')->fill('#newFeature-name', 'Avisos'),
        'Crear y elegir', '#stopped', 'Crear una feature nueva', ['#stopped' => 'La pantalla y algo más'],
    ],
]);

test('RF-05: mientras se quita una opción con la red lenta, las demás no se pueden cambiar', function () {
    feature($this->project);
    $page = slowly(withOptions(visit($this->url)))->press('Quitar la opción 1');

    // Al llegar la respuesta suben de sitio con lo que tenían: lo que se cambiara ahora se perdería.
    $page->assertScript('[...document.querySelectorAll("[id^=option-]:is(input)")].map((field) => field.readOnly).join()', 'true,true,true')
        ->assertScript('[...document.querySelectorAll(".page-option :is(input[type=checkbox], button)")].every((control) => control.disabled)')
        ->assertDontSee('Opción 3')->assertValue('#option-0', 'Dos')->assertValue('#option-1', 'Tres')
        ->assertScript('[...document.querySelectorAll(".page-option :is(input, button)")].some((control) => control.disabled || control.readOnly)', false);
});

test('RF-05: con dos peticiones seguidas y la red lenta, el foco sigue donde se escribe', function () {
    feature($this->project);
    $page = slowly(withOptions(visit($this->url)), 900);

    // La segunda no sale hasta que vuelve la primera, y entonces la persona ya está en otro campo.
    $page->press('Añadir otra opción')->press('Añadir otra opción')->click('#option-0')->keys('#option-0', 'End')
        ->typeSlowly('#option-0', ' y algo más que se sigue escribiendo', 90)->assertSee('Opción 5')
        ->assertScript('document.activeElement.id', 'option-0')->assertValue('#option-0', 'Una y algo más que se sigue escribiendo');
});

test('RF-05: con tres peticiones seguidas y la red lenta, el foco sigue donde se escribe', function () {
    feature($this->project);
    $page = slowly(withOptions(visit($this->url)), 900);

    // La segunda y la tercera salen juntas, y su respuesta pide mover el foco dos veces.
    $page->press('Añadir otra opción')->press('Añadir otra opción')->press('Quitar la opción 3')->click('#context')
        ->typeSlowly('#context', 'Se sigue escribiendo mientras llegan las dos', 90)->assertDontSee('Opción 5')
        ->assertScript('document.activeElement.id', 'context')->assertValue('#context', 'Se sigue escribiendo mientras llegan las dos');
});

test('RF-05: tras quitar una opción, el espacio no mueve la página', function () {
    feature($this->project);
    $page = withOptions(visit($this->url, NARROW))->press('Quitar la opción 1')->assertDontSee('Opción 3')->assertScript('document.activeElement.id', 'options');
    $page->script('window.before = window.scrollY');

    $page->typeSlowly('#options', 'a b c d', 100)->assertScript('window.scrollY === window.before')->assertScript('document.activeElement.id', 'options');
});

test('RF-05: al quitar una opción con la red lenta, lo que se sigue tecleando no cae en otra', function (string $field) {
    feature($this->project);
    $page = slowly(withOptions(visit($this->url)))->press('Quitar la opción 1')->click($field);

    // Tarda más en escribirse que en llegar la respuesta. El espacio pulsaría un botón que recibiera el foco, y la tilde
    // va a donde quedó el cursor, como lo que escribe el teclado de un móvil.
    $page->typeSlowly($field, ' y se sigue escribiendo algo más', 90)->assertDontSee('Opción 3')->assertScript('document.activeElement.id', 'options')
        ->assertScript('[...document.querySelectorAll("[id^=option-]:is(input)")].map((field) => field.value).join()', 'Dos,Tres');
})->with(['la que sube a su sitio' => '#option-1', 'la última, que desaparece' => '#option-2']);

test('RF-05: al quitar una opción con la red lenta, quien escribe fuera de ellas sigue en su campo', function () {
    feature($this->project);
    $page = slowly(withOptions(visit($this->url)))->press('Quitar la opción 1')->click('#context');

    $page->typeSlowly('#context', 'Se sigue escribiendo', 90)->assertDontSee('Opción 3')
        ->assertScript('document.activeElement.id', 'context')->assertValue('#context', 'Se sigue escribiendo');
});

test('RF-05: si Livewire deja de decir qué ha cambiado, el formulario sigue funcionando', function () {
    feature($this->project);
    $page = visit($this->url);
    $page->script('void window.Livewire.interceptMessage(({ message }) => { delete message.updates; })');

    $page->press('Crear una feature nueva')->assertSee('Crear y elegir')->assertDontSee('No se ha podido conectar.');
});

test('RF-05: si falla la red al quitar una opción, siguen todas y se pueden cambiar', function () {
    feature($this->project);
    $page = withOptions(visit($this->url));
    $page->script('(() => { window.fetch = () => Promise.reject(new TypeError("Failed to fetch")); })()');

    $page->press('Quitar la opción 1')->assertSee('No se ha podido conectar.')->fill('#option-2', 'Otra')->assertValue('#option-0', 'Una')->assertValue('#option-2', 'Otra')
        ->assertScript('[...document.querySelectorAll(".page-option :is(input, button)")].some((control) => control.disabled || control.readOnly)', false);
});

test('RF-05: con la red lenta tampoco se pierde lo escrito al corregir', function () {
    $blocker = blocker($this->ana, feature($this->project));
    $page = slowly(visit("/bloqueos/{$blocker->id}/corregir")->press('Siguiente')->assertSee('Paso 2 de 3')->fill('#option-0', 'Una')->fill('#option-1', 'Dos'));

    $page->press('Añadir otra opción')->click('#option-0')->keys('#option-0', 'End')->typeSlowly('#option-0', ' y algo más', 90)->assertSee('Opción 3')
        ->assertScript('document.activeElement.id', 'option-0')->assertValue('#option-0', 'Una y algo más')
        ->press('Quitar la opción 3')->assertScript('[...document.querySelectorAll("[id^=option-]:is(input)")].every((field) => field.readOnly)')->assertDontSee('Opción 3')
        ->press('Siguiente')->assertSee('Paso 3 de 3')->press('Enviar')->assertSee('La corrección se ha guardado');
    expect($blocker->options()->pluck('text')->all())->toBe(['Una y algo más', 'Dos']);
});

test('RF-05: al volver con «Atrás» en el navegador, el formulario no enseña lo que ya no tiene', function () {
    feature($this->project);
    $page = visit($this->url)->select('#featureId', 'Pago con tarjeta')->fill('#stopped', 'La pantalla')->fill('#consequence', 'Se retrasa');
    $page->navigate("/proyectos/{$this->project->id}")->assertSee('Por aprobar');
    $page->back();

    $page->assertScript('document.getElementById("stopped")?.matches(":disabled")', false)
        ->assertScript('["featureId", "stopped", "consequence"].map((id) => document.getElementById(id).value).join("")', '');
});

test('RF-08: al volver con «Atrás» en el navegador, la corrección enseña lo que pone el bloqueo', function () {
    $blocker = blocker($this->ana, feature($this->project));
    $page = visit("/bloqueos/{$blocker->id}/corregir")->fill('#stopped', 'Lo que no se ha enviado');
    $page->navigate("/proyectos/{$this->project->id}")->assertSee('Por aprobar');
    $page->back();

    $page->assertScript('document.getElementById("stopped")?.matches(":disabled")', false)->assertValue('#stopped', 'La pantalla de pago');
});

test('RF-03: con el nombre más largo, el formulario de una feature se ve sin bajar en un móvil', function (string $name) {
    $feature = feature($this->project, $name);

    visit("/features/{$feature->id}", NARROW)->assertSee('Corregir la feature')->assertScript(FITS)
        ->assertScript('document.getElementById("name").getBoundingClientRect().bottom < window.innerHeight');
})->with(['ideogramas' => str_repeat('漢', 512), 'sin espacios' => str_repeat('W', 512)]);

test('CA-78: un bloqueo se corrige solo con el teclado, también en un móvil', function () {
    $blocker = blocker($this->ana, feature($this->project));
    $page = visit("/bloqueos/{$blocker->id}", NARROW)->assertScript(FITS);
    tabTo($page, 'a[href$="/corregir"]')->keys(IN_FOCUS, 'Enter')->assertSee('Paso 1 de 3')->assertValue('#stopped', 'La pantalla de pago')->assertScript(FITS)
        // Mientras carga no se puede llegar a ningún campo.
        ->assertScript('document.querySelector("main fieldset").matches(":enabled")');
    tabTo($page, '#stopped')->keys(IN_FOCUS, ['End', '!', 'Enter'])->assertSee('Paso 2 de 3')->assertScript('document.activeElement.id', 'step-title')
        ->assertValue('#decision', '¿Qué tarjetas se admiten?')->assertValue('#option-0', 'Todas')->assertScript(FITS);
    tabTo($page, '#option-1')->keys(IN_FOCUS, ['End', '!', 'Enter'])->assertSee('Paso 3 de 3')->assertScript('document.activeElement.id', 'step-title')->assertScript(FITS);
    tabTo($page, NEXT)->keys(IN_FOCUS, 'Enter')
        ->assertSee('La corrección se ha guardado')->assertSee('Ana lo corrigió')->assertSee('Antes:')->assertScript(FITS)->assertNoJavaScriptErrors();

    expect($blocker->refresh()->stopped)->toBe('La pantalla de pago!')->and($blocker->options()->pluck('text')->all())->toBe(['Todas', 'Solo dos marcas!']);
});

test('CA-79: si alguien se adelanta, se explica en la página y no se pierde lo escrito', function (bool $strict) {
    config(['livewire.csp_safe' => $strict]);
    $nico = member($this->organization, ['name' => 'Nico']);
    $project = project($this->admin, $nico, members: [$this->ana], name: 'Web');
    // Con un resumen más largo que la pantalla, como suelen ser: al enviar, el aviso queda arriba.
    $blocker = blocker($this->ana, feature($project), ['context' => str_repeat('Una frase larga. ', 60)]);
    $page = visit("/bloqueos/{$blocker->id}/corregir", NARROW)->fill('#stopped', 'Lo que ha escrito Ana')->press('Siguiente')->assertSee('Paso 2 de 3')->press('Siguiente')->assertSee('Paso 3 de 3');
    correct($nico, $blocker, ['decision' => 'La de Nico', 'context' => $blocker->context]);

    $page->press('Enviar')->assertSee('Nico lo ha corregido')->assertSee('Lo que ha escrito Ana')->assertScript(FITS)->assertScript(READS_FAILURE)
        // Insistir tampoco pisa nada.
        ->press('Enviar')->assertSee('Nico lo ha corregido')
        // Y sigue al volver atrás para copiarlo.
        ->press('Atrás')->assertSee('Paso 2 de 3')->press('Atrás')->assertSee('Paso 1 de 3')->assertValue('#stopped', 'Lo que ha escrito Ana');
    expect($blocker->refresh()->stopped)->toBe('La pantalla de pago')->and($blocker->decision)->toBe('La de Nico');
})->with(['tal como está' => false, 'con la política estricta' => true]);

test('RF-08: los textos larguísimos de una corrección caben en un móvil y salen enteros', function () {
    $before = ['stopped' => str_repeat('Larguísimo', 11).' antes', 'context' => str_repeat('Larguísimo', 199).' antes'];
    $after = ['stopped' => str_repeat('Larguísimo', 11).' después', 'context' => str_repeat('Larguísimo', 199).' después'];
    $blocker = blocker($this->ana, feature($this->project), $before);
    correct($this->ana, $blocker, $after);

    $page = visit("/bloqueos/{$blocker->id}", NARROW)->assertSee('Después:')->assertScript(FITS);
    $shown = $page->script(<<<'JS'
        [...document.querySelectorAll('.page-changes dd')].map((text) => {
            // Ni el texto ni lo que lo rodea esconde una parte.
            const around = [];
            for (let box = text; box.tagName !== 'MAIN'; box = box.parentElement) around.push(box);

            return [text.textContent, around.every((box) => box.scrollHeight <= box.clientHeight + 1 && box.scrollWidth <= box.clientWidth + 1)];
        })
        JS);

    expect($shown)->toBe([
        ["Antes:{$before['stopped']}", true], ["Después:{$after['stopped']}", true],
        ["Antes:{$before['context']}", true], ["Después:{$after['context']}", true],
    ]);
});
