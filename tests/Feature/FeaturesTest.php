<?php

// Las features de un proyecto: crearlas, corregirlas y verlas en su página (RF-03).

use App\Infrastructure\Features\Feature;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/../SignsIn.php';
require_once __DIR__.'/../Projects.php';
require_once __DIR__.'/../Blockers.php';

beforeEach(function () {
    $this->travelTo('2026-12-31 10:00:00 UTC');
    [$this->organization, $this->admin] = orgAdmin();
    [$this->leader, $this->ana] = [member($this->organization, ['name' => 'Leo']), member($this->organization, ['name' => 'Ana'])];
    $this->project = project($this->admin, $this->leader, members: [$this->ana]);
});

/** Lo que envía el formulario al corregirla, abierto cuando estaba así. */
function featureChange(Feature $seen, array $data): array
{
    return [
        'current_name' => $seen->name, 'current_target_date' => $seen->target_date?->format('Y-m-d') ?? '', 'current_task_url' => $seen->task_url ?? '',
        'name' => $seen->name, 'target_date' => $seen->target_date?->format('Y-m-d') ?? '', 'task_url' => $seen->task_url ?? '', ...$data,
    ];
}

test('CA-73: una feature se crea solo con su nombre', function () {
    $home = "/proyectos/{$this->project->id}";
    $this->actingAs($this->ana)->get($home)->assertOk()->assertSee('Todavía no hay ninguna. Agrupan los bloqueos')->assertSee("{$home}/features/nueva");
    $this->get("{$home}/features/nueva")->assertOk()->assertSee('<title>Nueva feature · HoldBy</title>', false)->assertDontSee('No se ha guardado');

    $this->post("{$home}/features", ['name' => '  Pago con tarjeta ', 'target_date' => '', 'task_url' => ''])
        ->assertRedirect($home)->assertSessionHas('status', 'La feature se ha creado.');

    $feature = Feature::query()->sole();
    expect($feature->name)->toBe('Pago con tarjeta')->and($feature->target_date)->toBeNull()->and($feature->task_url)->toBeNull()
        ->and($feature->project_id)->toBe($this->project->id);
    $this->get($home)->assertSee('La feature se ha creado.')->assertSee('Pago con tarjeta')->assertDontSee('Todavía no hay ninguna')->assertDontSee('Ver en la herramienta');
    blockerForm($this->ana, $this->project)->assertSeeHtml("<option value=\"{$feature->id}\"")->assertSee('Pago con tarjeta');
});

test('RF-03: la fecha y el enlace se guardan, se ven y se corrigen', function () {
    $home = "/proyectos/{$this->project->id}";
    $this->actingAs($this->ana)->post("{$home}/features", ['name' => 'Pago', 'target_date' => '2027-02-15', 'task_url' => 'https://tareas.example/7'])->assertRedirect($home);
    $feature = Feature::query()->sole();
    $this->get($home)->assertSee('Para el 15 de febrero de 2027')
        ->assertSee('<a href="https://tareas.example/7" rel="noopener noreferrer">Ver en la herramienta de tareas', false);
    $this->get("/features/{$feature->id}")->assertOk()->assertSee('value="Pago"', false)->assertSee('value="2027-02-15"', false)->assertSee('value="https://tareas.example/7"', false);

    $this->post("/features/{$feature->id}", featureChange($feature, ['name' => 'Pago con tarjeta', 'target_date' => '', 'task_url' => 'https://tareas.example/8']))
        ->assertRedirect($home)->assertSessionHas('status', 'La feature se ha guardado.');

    $feature->refresh();
    expect([$feature->name, $feature->target_date, $feature->task_url])->toBe(['Pago con tarjeta', null, 'https://tareas.example/8']);
});

test('RF-03: dos features del mismo proyecto no se llaman igual', function () {
    feature($this->project);
    $other = feature($this->project, 'Avisos');
    $before = everythingBlocked();
    $new = "/proyectos/{$this->project->id}/features/nueva";

    $this->actingAs($this->ana)->post("/proyectos/{$this->project->id}/features", ['name' => 'pago con tarjeta', 'target_date' => '2027-02-15'])
        ->assertRedirect($new)->assertSessionHasErrors(['name' => 'Ya hay una feature con ese nombre en este proyecto.']);
    $this->followingRedirects()->post("/proyectos/{$this->project->id}/features", ['name' => 'pago con tarjeta', 'target_date' => '2027-02-15'])
        ->assertSee('No se ha guardado.')->assertSee('id="name-error"', false)->assertSee('value="pago con tarjeta"', false)->assertSee('value="2027-02-15"', false);
    $this->post("/features/{$other->id}", featureChange($other, ['name' => 'PAGO CON TARJETA']))
        ->assertRedirect("/features/{$other->id}")->assertSessionHasErrors('name');
    expect(everythingBlocked())->toEqual($before);

    // Otro proyecto sí puede tener la suya.
    $web = project($this->admin, $this->ana, name: 'Web');
    $this->post("/proyectos/{$web->id}/features", ['name' => 'Pago con tarjeta'])->assertSessionHasNoErrors();
    expect(Feature::query()->where('project_id', $web->id)->count())->toBe(1);
});

test('RF-03: dos features que se leen igual tampoco se llaman distinto', function (string $name) {
    $feature = feature($this->project);
    $other = feature($this->project, 'Avisos');
    $before = everythingBlocked();

    $this->actingAs($this->ana)->post("/proyectos/{$this->project->id}/features", ['name' => $name])->assertSessionHasErrors(['name' => 'Ya hay una feature con ese nombre en este proyecto.']);
    $this->post("/features/{$other->id}", featureChange($other, ['name' => $name]))->assertSessionHasErrors('name');
    expect(everythingBlocked())->toEqual($before);

    // La suya sí se puede escribir de otra forma, y se guarda tal como se escribe.
    $this->post("/features/{$feature->id}", featureChange($feature, ['name' => $name]))->assertSessionHasNoErrors();
    expect($feature->fresh()->name)->toBe($name);
})->with([
    'un espacio duro' => ["Pago con\u{00A0}tarjeta"],
    'dos espacios' => ['Pago  con tarjeta'],
    'algo que no se ve' => ["Pago con tar\u{200B}jeta"],
    'una nota sin cabeza, que tampoco' => ["Pago con tar\u{1D159}jeta"],
    'mayúsculas' => ['PAGO CON TARJETA'],
]);

test('RF-03: un nombre con la tilde escrita aparte es el mismo', function () {
    feature($this->project, 'Petición');

    $this->actingAs($this->ana)->post("/proyectos/{$this->project->id}/features", ['name' => "Peticio\u{0301}n"])->assertSessionHasErrors('name');
    $this->post("/proyectos/{$this->project->id}/features", ['name' => "Opcio\u{0301}n"])->assertSessionHasNoErrors();
    expect(Feature::query()->latest('id')->firstOrFail()->name)->toBe('Opción');
});

test('RNF-04: el enlace de una feature solo admite https', function (string $link) {
    $feature = feature($this->project, taskUrl: 'https://tareas.example/7');
    $before = everythingBlocked();
    $this->actingAs($this->ana)->post("/proyectos/{$this->project->id}/features", ['name' => 'Avisos', 'task_url' => $link])->assertSessionHasErrors('task_url')->assertSessionDoesntHaveErrors('name');
    $this->post("/features/{$feature->id}", featureChange($feature, ['task_url' => $link]))->assertRedirect("/features/{$feature->id}")->assertSessionHasErrors('task_url');
    $this->followingRedirects()->post("/proyectos/{$this->project->id}/features", ['name' => 'Avisos', 'task_url' => $link])
        ->assertSee('id="task_url-error"', false)->assertSee('value="Avisos"', false);

    expect(everythingBlocked())->toEqual($before);
})->with(['http://tareas.example/7', 'javascript:alert(1)', 'tareas.example', ' javascript:https://a.example', '//tareas.example']);

test('RF-03: sin permiso en el proyecto no se crean features', function (string $who, int $status) {
    $feature = feature($this->project);
    [, $foreign] = orgAdmin('Tienda Sur');
    $before = everythingBlocked();
    // Quien administra la organización tampoco tiene rol en el proyecto.
    $person = match ($who) {
        'sin rol' => member($this->organization), 'quien administra' => $this->admin, 'otra organización' => $foreign
    };
    $this->actingAs($person);

    // También con datos que no valen: el error no puede decir que existe.
    foreach (['Nueva', ''] as $name) {
        $this->post("/proyectos/{$this->project->id}/features", ['name' => $name])->assertStatus($status);
        $this->post("/features/{$feature->id}", featureChange($feature, ['name' => $name]))->assertStatus($status);
    }
    $this->get("/proyectos/{$this->project->id}/features/nueva")->assertStatus($status);
    $this->get("/features/{$feature->id}")->assertStatus($status)->assertDontSee('Pago con tarjeta');
    expect(everythingBlocked())->toEqual($before);
})->with([['sin rol', 403], ['quien administra', 403], ['otra organización', 404]]);

test('RF-03: todos los errores de una feature se dicen de una vez', function (array $data, array $errors) {
    $this->actingAs($this->ana)->post("/proyectos/{$this->project->id}/features", $data)->assertSessionHasErrors($errors);
    expect(Feature::query()->count())->toBe(0);
})->with([
    'nada' => [['name' => '   '], ['name']],
    'solo una nota sin cabeza, que no se ve' => [['name' => "\u{1D159}"], ['name']],
    'todo mal' => [['name' => '', 'target_date' => 'mañana', 'task_url' => 'http://a.example'], ['name', 'target_date' => 'No se ha entendido la fecha. Vuelve a escribirla.', 'task_url']],
    'un día que no existe' => [['name' => 'A', 'target_date' => '2027-02-30'], ['target_date']],
    'una lista en lugar de un texto' => [['name' => ['A']], ['name']],
    'un enlace larguísimo' => [['name' => 'A', 'task_url' => 'https://a.example/'.str_repeat('a', 2048)], ['task_url']],
]);

test('RF-03: no se corrige una feature sobre datos que ya no son los últimos', function () {
    $feature = feature($this->project);
    $change = featureChange($feature, ['name' => 'Mi versión']);
    $feature->update(['name' => 'La de Leo', 'target_date' => '2027-01-20', 'task_url' => 'https://tareas.example/leo']);
    $before = everythingBlocked();

    $page = $this->actingAs($this->ana)->post("/features/{$feature->id}", $change)->assertStatus(409)
        ->assertSee('Otra persona ha cambiado esta feature mientras lo hacías.')
        // Dentro de la tarjeta: el nombre sale también en otros sitios.
        ->assertSeeInOrder(['Así está ahora', 'Nombre', 'La de Leo', 'Fecha objetivo', '20 de enero de 2027', 'Enlace', 'https://tareas.example/leo', 'Abajo tienes lo que habías escrito'])
        ->assertSee('value="Mi versión"', false);
    expect(everythingBlocked())->toEqual($before);

    // Con lo que ahora se ve, ya se puede guardar.
    $page->assertSee('name="current_name" value="La de Leo"', false)->assertSee('name="current_target_date" value="2027-01-20"', false);
    $this->post("/features/{$feature->id}", featureChange($feature->fresh(), ['name' => 'Mi versión']))->assertRedirect("/proyectos/{$this->project->id}");
    expect($feature->fresh()->name)->toBe('Mi versión');
});

test('RF-03: si otra persona ya ha guardado justo lo mismo en una feature, se da por guardado', function () {
    $feature = feature($this->project);
    $same = ['name' => 'Pago con tarjeta y móvil', 'target_date' => '2027-01-20', 'task_url' => 'https://tareas.example/leo'];
    $change = featureChange($feature, $same);
    $feature->update($same);
    $before = everythingBlocked();

    $this->travel(1)->minutes();
    $this->actingAs($this->ana)->post("/features/{$feature->id}", $change)->assertRedirect("/proyectos/{$this->project->id}")->assertSessionHas('status', 'La feature se ha guardado.');
    expect(everythingBlocked())->toEqual($before);

    // Con una sola cosa distinta ya no es lo mismo.
    $this->post("/features/{$feature->id}", ['target_date' => '2027-01-21'] + $change)->assertStatus(409);
    expect(everythingBlocked())->toEqual($before);
});

test('RF-03: tras un error se sigue comparando con lo que se veía al abrirla', function () {
    $feature = feature($this->project);
    $this->actingAs($this->ana)->post("/features/{$feature->id}", featureChange($feature, ['name' => '']))->assertRedirect("/features/{$feature->id}");
    $feature->update(['name' => 'La de Leo']);

    $this->get("/features/{$feature->id}")->assertSee('name="current_name" value="Pago con tarjeta"', false);
    // Sin lo que se veía, que solo puede faltar a mano, no se guarda.
    $this->post("/features/{$feature->id}", ['name' => 'Otra'])->assertSessionHasErrors('name');
    expect($feature->fresh()->name)->toBe('La de Leo');
});

test('RNF-04: el nombre y el enlace de una feature tienen un máximo', function (string $field, string $fits, string $tooLong, string $error) {
    $feature = feature($this->project, 'Avisos');
    $before = everythingBlocked();
    $url = "/proyectos/{$this->project->id}/features";
    $this->actingAs($this->ana)->post($url, ['name' => 'Otra', $field => $tooLong])->assertSessionHasErrors([$field => $error]);
    $this->post("/features/{$feature->id}", featureChange($feature, [$field => $tooLong]))->assertSessionHasErrors($field);
    $this->followingRedirects()->post($url, ['name' => 'Otra', $field => $tooLong])->assertSee($error)->assertSee("value=\"{$tooLong}\"", false);
    expect(everythingBlocked())->toEqual($before);

    $this->post($url, ['name' => 'Otra', $field => $fits])->assertRedirect("/proyectos/{$this->project->id}");
    expect(Feature::query()->latest('id')->firstOrFail()->{$field})->toBe($fits);
})->with([
    'el nombre' => ['name', str_repeat('ñ', 512), str_repeat('ñ', 513), 'Es demasiado largo: 512 caracteres como máximo.'],
    'el enlace' => ['task_url', 'https://a.example/'.str_repeat('a', 2030), 'https://a.example/'.str_repeat('a', 2031), 'Es demasiado largo: 2048 caracteres como máximo.'],
]);

test('RF-03: el nombre más largo cabe en el índice que impide repetirlo', function () {
    // Cuatro bytes por letra y sin repetirse, para que PostgreSQL no lo pueda comprimir.
    $name = implode('', array_map(fn (int $index): string => mb_chr(0x20000 + ($index * 7919) % 40000), range(1, 512)));
    expect(strlen($name))->toBe(2048);
    feature($this->project, $name);

    $this->actingAs($this->ana)->post("/proyectos/{$this->project->id}/features", ['name' => $name])->assertSessionHasErrors(['name' => 'Ya hay una feature con ese nombre en este proyecto.']);
    expect(Feature::query()->sole()->name)->toBe($name);
});

test('RF-03: la fecha objetivo puede haber pasado', function () {
    $this->actingAs($this->ana)->post("/proyectos/{$this->project->id}/features", ['name' => 'Avisos', 'target_date' => '2025-01-15'])->assertSessionHasNoErrors();
    $feature = Feature::query()->sole();
    expect($feature->target_date?->format('Y-m-d'))->toBe('2025-01-15');

    $this->post("/features/{$feature->id}", featureChange($feature, ['target_date' => '2024-02-29']))->assertSessionHasNoErrors();
    expect($feature->fresh()->target_date?->format('Y-m-d'))->toBe('2024-02-29');
    $this->post("/features/{$feature->id}", featureChange($feature->fresh(), ['target_date' => 'ayer']))->assertSessionHasErrors('target_date');
});

test('RNF-04: el nombre de una feature se enseña como texto', function () {
    $feature = feature($this->project, '<script>alert(1)</script>');
    blocker($this->ana, $feature);
    foreach (["/proyectos/{$this->project->id}", "/features/{$feature->id}", "/proyectos/{$this->project->id}/bloqueos/nuevo", '/bloqueos/'.DB::table('blockers')->value('id')] as $url) {
        expect((string) $this->actingAs($this->ana)->get($url)->assertOk()->getContent())->not->toContain('<script>alert(1)')->toContain('&lt;script&gt;alert(1)');
    }
});

test('RF-03: una feature creada desde un bloqueo se corrige aunque se pegara con caracteres que no se ven', function (string $name, string $url) {
    blockerForm($this->ana, $this->project)->call('startFeature')->set('newFeature', ['name' => $name, 'target_date' => '', 'task_url' => $url])
        ->call('createFeature')->assertHasNoErrors();
    $feature = Feature::query()->sole();

    $this->actingAs($this->ana)->post("/features/{$feature->id}", featureChange($feature, ['name' => 'Avisos nuevos']))->assertRedirect("/proyectos/{$this->project->id}");
    expect($feature->fresh()->name)->toBe('Avisos nuevos');
})->with([
    'al final del nombre' => ["Avisos\u{200B}", ''],
    'al principio del nombre' => ["\u{FEFF}Avisos", ''],
    'al final del enlace' => ['Avisos', "https://a.example/7\u{200B}"],
    'otros que Laravel también quita' => ["\u{2060}\u{180E}Avisos\u{3164}\u{00AD}", ''],
]);
