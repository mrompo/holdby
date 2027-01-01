<?php

// El registro de los fallos (RNF-10). La imagen de producción se comprueba en scripts/test-image.sh.

use App\Infrastructure\Access\Organization;
use App\Infrastructure\Access\Person;
use Dom\HTMLDocument;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Database\Connection;
use Illuminate\Http\Request;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Events\JobTimedOut;
use Illuminate\Queue\Jobs\SyncJob;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\View;
use Illuminate\Testing\TestResponse;
use Symfony\Component\Console\Exception\CommandNotFoundException;
use Symfony\Component\Console\Exception\RuntimeException as ConsoleException;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Tests\FailingJob;
use Tests\TestCase;

require_once __DIR__.'/../SignsIn.php';
require_once __DIR__.'/../Projects.php';

// El registro lleva la hora del servidor, no la que fija la prueba.
const WRITTEN_AT = '/^\[\d{4}-\d\d-\d\d \d\d:\d\d:\d\d\] /';

beforeEach(function () {
    $this->travelTo('2026-03-02 09:00:00 UTC');
    $this->log = tempnam(sys_get_temp_dir(), 'registro');
    config([
        'app.debug' => false,
        'holdby.version' => 'abc123',
        'logging.default' => 'single',
        'logging.channels.single.path' => $this->log,
    ]);
});

afterEach(fn () => unlink($this->log));

/** Lo escrito, tal como lo guarda el servidor. */
function written(string $log): string
{
    return (string) file_get_contents($log);
}

test('RNF-10: un fallo en una página queda registrado', function () {
    Route::get('/rota/{number}', fn () => throw new RuntimeException('Se ha roto algo', previous: new LogicException('Por esto otro')));

    $this->get('/rota/7')->assertStatus(500)->assertSee('Algo ha fallado')->assertDontSee('Se ha roto algo');

    expect(written($this->log))->toMatch(WRITTEN_AT)
        ->toContain('GET rota/{number}')
        ->toContain('abc123')
        ->toContain('RuntimeException: Se ha roto algo')
        ->toContain('LogicException: Por esto otro')
        // Dónde, y por dónde se llegó.
        ->toContain('tests/Feature/FailureLogTest.php:'.(__LINE__ - 10))
        ->toContain('Router->')
        // Un fallo, una línea: así se busca y se lee en el registro del proveedor.
        ->and(substr_count(trim(written($this->log)), "\n"))->toBe(0);
});

test('RNF-10: los fallos de la cola y de las tareas quedan registrados', function () {
    config(['queue.default' => 'database']);
    FailingJob::dispatch();
    $this->artisan('queue:work', ['--once' => true, '--tries' => 1]);

    $fromQueue = written($this->log);
    expect($fromQueue)->toMatch(WRITTEN_AT)
        ->toContain('"job":"Tests\\\\FailingJob"')->toContain('abc123')->toContain('RuntimeException: Falla el trabajo');

    // El proceso de la cola sigue: va a por otro trabajo y no hay más.
    $this->artisan('queue:work', ['--once' => true, '--tries' => 1, '--sleep' => 0]);
    file_put_contents($this->log, '');
    Schedule::call(fn () => throw new RuntimeException('Falla la tarea'))->name('tarea-de-prueba')->everyMinute();
    $this->artisan('schedule:run');

    expect(written($this->log))->toMatch(WRITTEN_AT)
        ->toContain('tarea-de-prueba')->toContain('abc123')->toContain('RuntimeException: Falla la tarea')
        // Lo que ya terminó no se le achaca al siguiente.
        ->not->toContain('FailingJob');
});

test('RNF-10: el registro no lleva datos personales ni secretos', function (Closure $break, string $known = 'Exception') {
    $secrets = [
        'email' => 'leo@norte.example', 'password' => 'contraseña "de" prueba', 'token' => str_repeat('a1', 32),
        'cookie' => str_repeat('sesion12', 5),
    ];
    $this->actingAs(person());
    area(organizationWithAdmin()[0], 'Área Reservada');
    Route::middleware('web')->post('/rota/{number}', fn (Request $request) => $break($request, $secrets));

    // Lo que va en la cookie no va en el formulario. Un valor corto que es parte de otro no deja a la vista el resto.
    $sent = ['antes' => 'contraseña', ...Arr::except($secrets, 'cookie'), 'lista' => [$secrets['password']]];
    $this->withCookie('holdby-prueba', $secrets['cookie'])->post('/rota/7', $sent)->assertStatus(500);

    // Lo que hay que saber sí está.
    $log = written($this->log);
    expect($log)->toContain('POST rota/{number}')->toContain($known);
    foreach ([...$secrets, json_encode($secrets['password']), 'leo@', 'norte.example', 'de" prueba', 'Reservada', 'área reservada'] as $secret) {
        expect($log)->not->toContain(trim($secret, '"'));
    }
})->with([
    'en el mensaje' => [fn (Request $request, array $secrets) => throw new RuntimeException('No vale: '.implode(' y ', $secrets))],
    'en el de un fallo anterior' => [fn (Request $request, array $secrets) => throw new RuntimeException('Fallo', previous: new LogicException(implode(' y ', $secrets)))],
    'entre los argumentos' => [fn (Request $request, array $secrets) => (function (string ...$values): void {
        throw new RuntimeException('Fallo');
    })(...array_values($secrets))],
    'en una consulta' => [fn (Request $request, array $secrets) => DB::select('select * from people where no_existe in (?, ?, ?, ?)', array_values($secrets)), 'SQLSTATE[42703]'],
    'en lo que explica la base de datos' => [fn () => Person::factory()->create(['email' => 'leo@norte.example']), 'SQLSTATE[23505]'],
    'en una fila que no se ha enviado' => [fn () => area(Organization::query()->where('name', 'Tienda Norte')->sole(), 'Área Reservada'), 'SQLSTATE[23505]'],
    'en un valor que la base de datos no entiende' => [fn (Request $request, array $secrets) => DB::select('select ?::int', [$secrets['password']]), 'SQLSTATE[22P02]'],
]);

test('RNF-10: de un fallo de la base de datos se sabe la consulta, el código y la restricción', function () {
    person();
    Route::get('/rota', fn () => person());

    $this->get('/rota')->assertStatus(500);

    expect(written($this->log))->toContain('SQLSTATE[23505]')->toContain('people_email')->toContain('insert into');
});

// Sin conexión, PDO no da el código de PostgreSQL sino el suyo.
test('RNF-10: si no hay conexión con la base de datos se sabe por qué', function () {
    config(['database.connections.caida' => [...config('database.connections.pgsql'), 'host' => '127.0.0.1', 'port' => 1, 'password' => 'clave-inventada']]);
    Route::get('/rota', fn () => DB::connection('caida')->select('select 1'));

    $this->get('/rota')->assertStatus(500);

    expect(written($this->log))->toContain('SQLSTATE[08006]')->toContain('Connection refused')->not->toContain('clave-inventada');
});

test('RNF-10: si la conexión se corta a medias se sabe por qué', function () {
    config(['database.connections.cortada' => config('database.connections.pgsql')]);
    Route::get('/rota', fn () => DB::connection('cortada')->transaction(function (Connection $cut): void {
        DB::select('select pg_terminate_backend(?)', [$cut->scalar('select pg_backend_pid()')]);
        $cut->select('select 1');
    }));

    $this->get('/rota')->assertStatus(500);

    expect(written($this->log))->toContain('SQLSTATE[HY000] no connection to the server');
});

test('RNF-10: un mensaje de varias líneas se apunta en una', function () {
    Route::get('/rota', fn () => throw new RuntimeException("Se ha roto\n  Åsa\r\nuno", previous: new LogicException("Por esto\notro")));
    $this->get('/rota')->assertStatus(500);

    expect(written($this->log))->toContain('Se ha roto Åsa uno')->toContain('Por esto otro')
        ->and(substr_count(trim(written($this->log)), "\n"))->toBe(0);
});

// Laravel para el proceso sin avisar de ningún fallo.
test('RNF-10: un trabajo de la cola que tarda demasiado queda registrado', function () {
    $job = new SyncJob(app(), json_encode(['displayName' => FailingJob::class, 'job' => FailingJob::class]), 'sync', 'sync');
    event(new JobProcessing('sync', $job));

    event(new JobTimedOut('sync', $job));

    expect(written($this->log))->toMatch(WRITTEN_AT)
        ->toContain('"job":"Tests\\\\FailingJob"')->toContain('abc123')->toContain('TimeoutExceededException');
});

// Sin petición con la que comparar: en la cola, un correo solo se reconoce por su forma.
test('RNF-10: un correo o el secreto de un enlace tampoco salen de la cola', function () {
    config(['queue.default' => 'database']);
    $secret = str_repeat('0f', 32);
    FailingJob::dispatch("550 <leo.ejemplo+1@norte.example> no existe; enlace {$secret}");

    $this->artisan('queue:work', ['--once' => true, '--tries' => 1]);

    expect(written($this->log))->toContain('no existe')->not->toContain('norte.example')->not->toContain($secret);
});

/** Lo que enseña la consola cuando un comando falla así. */
function shownInConsole(Throwable $failure): string
{
    $output = new BufferedOutput;
    app(ExceptionHandler::class)->renderForConsole($output, $failure);

    return $output->fetch();
}

// La salida de los comandos, como la de las migraciones, va al mismo sitio que el registro.
test('RNF-10: la salida de un comando que falla no enseña los valores de la consulta', function () {
    person();
    Artisan::command('se-rompe', fn () => person());

    $code = app(ConsoleKernel::class)->handle(new ArrayInput(['command' => 'se-rompe']), $output = new BufferedOutput);

    expect($code)->toBe(1)
        ->and($output->fetch())->toContain('El motivo está en el registro.')->not->toContain('leo@norte.example')->not->toContain('Leo')
        ->and(written($this->log))->toContain('SQLSTATE[23505]')->not->toContain('leo@norte.example');
});

// Laravel no apunta algunos fallos, y la consola remite al registro: sin esto, el motivo no estaría en ningún sitio.
test('RNF-10: el motivo de un comando que falla está en el registro aunque Laravel no lo apunte', function (Closure $break, string $reason) {
    Artisan::command('se-rompe', $break);

    $code = app(ConsoleKernel::class)->handle(new ArrayInput(['command' => 'se-rompe']), $output = new BufferedOutput);

    expect($code)->toBe(1)->and($output->fetch())->toContain('El motivo está en el registro.')
        ->and(substr_count(written($this->log), $reason))->toBe(1);
})->with([
    'algo que no existe' => [fn () => Person::query()->findOrFail(999), 'ModelNotFoundException'],
    'una respuesta cortada' => [fn () => abort(503, 'Proveedor caído'), 'Proveedor caído'],
    'uno que Laravel sí apunta' => [fn () => throw new RuntimeException('Se ha roto algo'), 'Se ha roto algo'],
]);

test('RNF-10: un fallo de consola que lleva dentro el de una consulta tampoco enseña sus valores', function () {
    $query = rescue(fn () => person() && person(), fn (Throwable $failure) => $failure, false);

    expect(shownInConsole(new ConsoleException('No se pudo', 0, $query)))
        ->toContain('El motivo está en el registro.')->not->toContain('leo@norte.example');
});

test('RNF-10: la consola explica un comando mal escrito, y todo al desarrollar', function () {
    expect(shownInConsole(new CommandNotFoundException('Command "no-existe" is not defined.')))->toContain('no-existe');

    config(['app.debug' => true]);
    expect(shownInConsole(new RuntimeException('Se ha roto algo')))->toContain('Se ha roto algo');
});

test('RNF-10: lo enviado tampoco sale escrito de otra forma', function (Closure $write) {
    $sent = ['name' => 'Ágata/"Inventada" Ñu', 'email' => 'lía.pérez+x@norte.example'];
    Route::post('/rota', fn () => throw new RuntimeException('No vale: '.implode(' y ', array_map($write, $sent)).'.'));

    $this->post('/rota', $sent)->assertStatus(500);

    expect(written($this->log))->toContain('No vale: [oculto] y [oculto].');
})->with([
    'para una dirección' => [urlencode(...)],
    'para una dirección, con %20' => [rawurlencode(...)],
    'en JSON' => [fn (string $value): string => trim((string) json_encode($value), '"')],
    'en JSON con tildes' => [fn (string $value): string => trim((string) json_encode($value, JSON_UNESCAPED_UNICODE), '"')],
    'en JSON con barras' => [fn (string $value): string => trim((string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), '"')],
    'con alguna mayúscula cambiada' => [strtolower(...)],
    'en minúsculas' => [mb_strtolower(...)],
    'en mayúsculas' => [mb_strtoupper(...)],
]);

/** Lo que envía el formulario de un bloqueo al pulsar «Siguiente», con el estado que devolvió el servidor la última vez. */
function pressNext(TestCase $test, string $state, array $written = []): TestResponse
{
    return $test->postJson(app('livewire')->getUpdateUri(), ['components' => [[
        'snapshot' => $state, 'updates' => $written, 'calls' => [['method' => 'next', 'params' => [], 'metadata' => []]],
    ]]], ['X-Livewire' => '1']);
}

/** El formulario de un bloqueo recién abierto. */
function openedForm(TestCase $test): string
{
    [, $ana] = orgAdmin();
    $project = project($ana, $ana);
    $page = (string) $test->actingAs($ana)->get("/proyectos/{$project->id}/bloqueos/nuevo")->assertOk()->getContent();

    return (string) HTMLDocument::createFromString($page, LIBXML_NOERROR)->querySelector('[data-blocker-form]')?->getAttribute('wire:snapshot');
}

// Lo escrito en los pasos anteriores no vuelve a enviarse suelto: va dentro del estado de Livewire, en JSON.
test('RNF-10: lo que se escribió en un paso anterior de un formulario tampoco sale', function () {
    $written = ['consequence' => 'Ágata "la jefa" no cobra', 'options.0.text' => 'Llamar a Ágata'];
    $state = pressNext($this, openedForm($this), $written)->assertOk()->json('components.0.snapshot');
    View::composer('livewire.blocker-form', fn () => throw new RuntimeException('No vale: '.implode(' y ', $written).'.'));

    pressNext($this, $state)->assertStatus(500);

    expect(written($this->log))->toContain('No vale: [oculto] y [oculto].')->not->toContain('gata');
});

// Todos los formularios de Livewire se envían a la misma dirección: sola no dice cuál ha fallado.
test('RNF-10: de un formulario que se actualiza sin recargarse se sabe la página', function () {
    $state = openedForm($this);
    View::composer('livewire.blocker-form', fn () => throw new RuntimeException('Se ha roto algo'));

    pressNext($this, $state)->assertStatus(500);

    expect(written($this->log))->toMatch('#"page":"POST livewire-\w+/update en proyectos/\{project\}/bloqueos/nuevo"#');
});

test('RNF-10: un estado inventado no impide apuntar el fallo', function (mixed $state) {
    Route::post('/rota', fn () => throw new RuntimeException('Se ha roto algo'))->name('prueba.livewire.update');

    $this->postJson('/rota', ['components' => [['snapshot' => $state]]])->assertStatus(500);

    expect(written($this->log))->toContain('Se ha roto algo')->toContain('"page":"POST rota"');
})->with([
    'una página que no existe' => '{"memo":{"path":"inventada"}}',
    'una dirección que no vale' => '{"memo":{"path":"//:0"}}',
    'una lista' => '{"memo":{"path":["una"]}}',
    'algo que no es JSON' => '{inventado',
    'algo que no es un texto' => [['memo' => 1]],
]);

// En la cola no hay petición con la que comparar.
test('RNF-10: un correo codificado para una dirección tampoco sale de la cola', function () {
    config(['queue.default' => 'database']);
    FailingJob::dispatch('POST https://correo.example/?to=leo.ejemplo%2B1%40norte.example&asunto=1 ha fallado');

    $this->artisan('queue:work', ['--once' => true, '--tries' => 1]);

    expect(written($this->log))->toContain('correo.example')->toContain('ha fallado')->not->toContain('leo.ejemplo')->not->toContain('norte.example');
});

test('RNF-10: un texto que empieza como un JSON y no lo es tampoco sale', function () {
    Route::post('/rota', fn () => throw new RuntimeException('No vale: [Ágata] no cobra.'));

    $this->post('/rota', ['name' => '[Ágata] no cobra'])->assertStatus(500);

    expect(written($this->log))->toContain('No vale: [oculto].');
});

// Buscar en algo así agotaría la memoria, y el fallo no quedaría apuntado.
test('RNF-10: con un envío enorme el fallo se apunta sin su mensaje', function (Closure $sent) {
    Route::post('/rota', fn () => throw new RuntimeException('No vale: Ágata'))->name('prueba.livewire.update');
    memory_reset_peak_usage();
    $before = memory_get_usage();

    $this->postJson('/rota', $sent())->assertStatus(500);

    expect(written($this->log))->toContain('RuntimeException: [oculto]')->toContain('"page":"POST rota"')->not->toContain('Ágata')
        ->and(memory_get_peak_usage() - $before)->toBeLessThan(60 * 1024 * 1024);
})->with([
    'en el estado de un formulario' => [fn (): array => ['components' => [['snapshot' => '['.str_repeat('[1],', 300_000).'"Ágata"]']]]],
    'en una lista' => [fn (): array => ['lista' => [...array_fill(0, 130_000, 'abcd'), 'Ágata']]],
]);

test('RNF-10: con miles de valores se ocultan igual y sin agotar la memoria', function () {
    Route::post('/rota', fn () => throw new RuntimeException('No vale: valor-14000'));
    $values = array_map(fn (int $i): string => "valor-{$i}", range(1, 14_000));
    $before = memory_get_usage();
    memory_reset_peak_usage();

    $this->postJson('/rota', ['estado' => json_encode($values)])->assertStatus(500);

    expect(written($this->log))->toContain('No vale: [oculto]')->not->toContain('14000')
        ->and(memory_get_peak_usage() - $before)->toBeLessThan(60 * 1024 * 1024);
});

// El nombre de un campo no se busca entre lo enviado, y en uno larguísimo buscar correos costaba muchos segundos.
test('RNF-10: un mensaje enorme no sale, y uno largo sigue sin correos', function () {
    Route::post('/rota', fn (Request $request) => throw new RuntimeException('No existe '.array_key_first($request->all())));
    $send = fn (string $name) => $this->postJson('/rota', [$name => 'x'])->assertStatus(500);

    $send(str_repeat('z', 40_000).' leo@norte.example');
    expect(written($this->log))->toContain('RuntimeException: [oculto] {')->not->toContain('zzzz');

    file_put_contents($this->log, '');
    $send(str_repeat('z', 20_000).' leo@norte.example lia%40norte.example');
    expect(written($this->log))->toContain('zzzz [oculto] [oculto] {')->not->toContain('norte');
});

// Con pocos pasos permitidos, una búsqueda que vuelve atrás letra a letra se rinde: así no depende de lo rápido que vaya.
test('RNF-10: buscar correos en un texto largo no vuelve atrás letra a letra', function () {
    $before = ['pcre.jit' => ini_get('pcre.jit'), 'pcre.backtrack_limit' => ini_get('pcre.backtrack_limit')];
    Route::get('/rota', function () {
        ini_set('pcre.jit', '0');
        ini_set('pcre.backtrack_limit', '5000');

        throw new RuntimeException(str_repeat('z', 20_000).' leo@norte.example');
    });

    try {
        $this->get('/rota')->assertStatus(500);
    } finally {
        array_walk($before, fn (string $value, string $name) => ini_set($name, $value));
    }

    expect(written($this->log))->toContain('zzzz [oculto] {');
});

// Lo enviado puede coincidir con un trozo del secreto, y el secreto puede ir dentro de lo enviado.
test('RNF-10: un secreto no sale a trozos, ni lo que se envió a su alrededor', function (string $sent, string $message) {
    Route::post('/rota', fn () => throw new RuntimeException($message));

    $this->post('/rota', ['enviado' => $sent])->assertStatus(500);

    expect(written($this->log))->toContain('RuntimeException: No vale [oculto] {');
})->with([
    'un trozo del secreto' => ['cafe', 'No vale '.str_repeat('b', 30).'cafe'.str_repeat('d', 30)],
    'el mensaje con el enlace' => ['Hola, Nuria: /activar#'.str_repeat('b', 64).' caduca el lunes', 'No vale Hola, Nuria: /activar#'.str_repeat('b', 64).' caduca el lunes'],
    'un texto que empieza por el secreto, pegado a otra cifra' => [str_repeat('b', 64).' de Nuria', 'No vale a'.str_repeat('b', 64).' de Nuria'],
]);

test('RNF-10: los nombres internos de un formulario de Livewire sí salen', function () {
    $state = openedForm($this);
    View::composer('livewire.blocker-form', fn () => throw new RuntimeException('No se encuentra livewire.blocker-form'));

    pressNext($this, $state)->assertStatus(500);

    expect(written($this->log))->toContain('No se encuentra livewire.blocker-form');
});

test('RNF-10: se ocultan los valores de cuatro letras o más', function () {
    Route::post('/rota', fn () => throw new RuntimeException('Corto abc, largo wxyz'));

    $this->post('/rota', ['corto' => 'abc', 'largo' => 'wxyz'])->assertStatus(500);

    expect(written($this->log))->toContain('Corto abc, largo [oculto]');
});

// PostgreSQL repite en el mensaje el valor que no entiende, y este no se ha enviado.
test('RNF-10: un valor guardado que la base de datos no entiende no sale en el registro', function () {
    Route::get('/rota', fn () => DB::select('select name::int from people where id = ?', [person(['name' => 'Ágata Inventada'])->id]));

    $this->get('/rota')->assertStatus(500);

    expect(written($this->log))->toContain('SQLSTATE[22P02]')->not->toContain('Ágata');
});

test('RNF-10: a un fallo no se le achaca lo que ya ha terminado', function () {
    Schedule::call(fn () => null)->name('tarea-terminada')->everyMinute();
    $this->artisan('schedule:run');
    // En la misma petición, sin pasar por la cola.
    Route::get('/rota', function (): never {
        dispatch_sync(fn () => null);

        throw new RuntimeException('Falla la página');
    });

    $this->get('/rota')->assertStatus(500);

    expect(written($this->log))->toContain('Falla la página')->not->toContain('tarea-terminada')->not->toContain('"job"');
});
