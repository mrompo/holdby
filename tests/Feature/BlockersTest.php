<?php

// Crear un bloqueo y verlo (RF-05, RNF-04 y RNF-11). El formulario se prueba en el servidor; el teclado y el
// móvil, en tests/Browser.

use App\Application\Blockers\CreateBlocker;
use App\Application\Features\CreateFeature;
use App\Application\Features\UpdateFeature;
use App\Domain\Blockers\AnswerOption;
use App\Domain\Blockers\AnswerType;
use App\Domain\Blockers\BlockerStatus;
use App\Domain\Features\FeatureDetails;
use App\Infrastructure\Blockers\Blocker;
use App\Infrastructure\Features\Feature;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Spatie\Permission\PermissionRegistrar;

require_once __DIR__.'/../SignsIn.php';
require_once __DIR__.'/../Projects.php';
require_once __DIR__.'/../Blockers.php';

beforeEach(function () {
    $this->travelTo('2026-12-31 10:00:00 UTC');
    Mail::fake();
    Notification::fake();
    [$this->organization, $this->admin] = orgAdmin();
    [$this->leader, $this->ana] = [member($this->organization, ['name' => 'Leo']), member($this->organization, ['name' => 'Ana'])];
    $this->project = project($this->admin, $this->leader, members: [$this->ana]);
    $this->feature = feature($this->project, taskUrl: 'https://tareas.example/7');
});

/** @return list<array{text: string, recommended: bool}> */
function options(string ...$texts): array
{
    return array_map(fn (string $text): array => ['text' => ltrim($text, '*'), 'recommended' => str_starts_with($text, '*')], array_values($texts));
}

test('CA-74: un bloqueo con opciones queda por aprobar', function () {
    $form = filledBlockerForm($this->ana, $this->feature, ['answerType' => 'options', 'options' => options('Todas', '*Solo dos marcas', 'Ninguna')])
        ->call('next')->assertSet('step', 2)->call('next')->assertSet('step', 3)->assertHasNoErrors()->call('submit');

    $blocker = Blocker::query()->sole();
    $form->assertRedirect("/bloqueos/{$blocker->id}");
    expect($blocker->status)->toBe(BlockerStatus::PendingApproval)
        ->and($blocker->created_by_id)->toBe($this->ana->id)
        ->and([$blocker->version, $blocker->text_version])->toBe([1, 1])
        ->and($blocker->options->map(fn ($option): array => [$option->text, $option->is_recommended])->all())
        ->toBe([['Todas', false], ['Solo dos marcas', true], ['Ninguna', false]]);

    // El equipo lo ve.
    foreach ([$this->ana, $this->leader] as $person) {
        asPerson($this, $person)->get("/bloqueos/{$blocker->id}")->assertOk()->assertSee('Por aprobar')->assertSee('La pantalla de pago')
            ->assertSee('¿Qué tarjetas se admiten?')->assertSee('Cada marca tiene su comisión.')->assertSee('El pago con tarjeta se retrasa.')
            ->assertSeeInOrder(['Todas', 'Solo dos marcas', 'Recomendada', 'Ninguna'])->assertSee('Pago con tarjeta')
            ->assertSee('href="https://tareas.example/7"', false)->assertSee('Ver en la herramienta de tareas');
        $this->get("/proyectos/{$this->project->id}")->assertOk()->assertSee('La pantalla de pago')->assertSee("/bloqueos/{$blocker->id}");
    }
    // Y nadie de fuera, tampoco quien administra la organización ni quien administra HoldBy.
    [, $foreign] = orgAdmin('Tienda Sur');
    foreach ([[member($this->organization), 403], [$this->admin, 403], [holdByAdmin(), 403], [$foreign, 404]] as [$person, $status]) {
        asPerson($this, $person)->get("/bloqueos/{$blocker->id}")->assertStatus($status)->assertDontSee('La pantalla de pago');
    }
    Mail::assertNothingOutgoing();
    Notification::assertNothingSent();
});

test('CA-75: un bloqueo de respuesta libre no lleva opciones', function () {
    // Unas opciones escritas antes de cambiar de idea no se guardan.
    filledBlockerForm($this->ana, $this->feature, ['options' => options('Todas', '*Ninguna')])->call('submit')->assertHasNoErrors();

    $blocker = Blocker::query()->sole();
    expect($blocker->status)->toBe(BlockerStatus::PendingApproval)
        ->and($blocker->answer_type)->toBe(AnswerType::FreeText)
        ->and($blocker->options)->toHaveCount(0);
    $this->actingAs($this->leader)->get("/bloqueos/{$blocker->id}")->assertSee('Con texto libre')->assertDontSee('Eligiendo una');
});

test('CA-76: sin contexto completo no se envía', function (string $field, string $value, int $step) {
    $form = filledBlockerForm($this->ana, $this->feature, [$field => $value])->call('submit')->assertHasErrors($field)
        ->assertSet('step', $step)->assertSeeHtml("id=\"{$field}-error\"")->assertSet($field, $value);

    foreach (array_diff_key(['stopped' => 'La pantalla de pago', 'decision' => '¿Qué tarjetas se admiten?', 'context' => 'Cada marca tiene su comisión.'], [$field => 1]) as $kept => $text) {
        $form->assertSet($kept, $text);
    }
    expect(Blocker::query()->count())->toBe(0);
})->with([
    'sin feature' => ['featureId', '', 1],
    'una feature que no es un número' => ['featureId', 'la mía', 1],
    'sin qué está parado' => ['stopped', '', 1],
    'solo espacios en qué está parado' => ['stopped', " \n\t ", 1],
    'sin qué pasa si no llega' => ['consequence', '', 1],
    'espacios que no se ven' => ['consequence', "\u{00A0}\u{200B}", 1],
    'sin decisión' => ['decision', '   ', 2],
    'sin contexto' => ['context', '', 2],
    'sin decir cómo se responde' => ['answerType', '', 2],
]);

test('CA-76: cada paso dice todo lo que le falta, y solo lo suyo', function () {
    blockerForm($this->ana, $this->project)->assertHasNoErrors()->call('next')
        ->assertHasErrors(['featureId', 'stopped', 'consequence'])->assertHasNoErrors(['decision', 'context', 'answerType'])
        ->assertSet('step', 1)->assertDispatched('focus-field', id: 'featureId')
        ->set(['featureId' => (string) $this->feature->id, 'stopped' => 'La pantalla', 'consequence' => 'Se retrasa'])->call('next')
        ->assertHasNoErrors()->assertSet('step', 2)->assertDispatched('focus-field', id: 'step-title')->call('next')
        ->assertHasErrors(['decision', 'context', 'answerType'])->assertSet('step', 2)->assertDispatched('focus-field', id: 'decision');
});

test('RF-05: las opciones son de dos a cinco y distintas', function (array $options, string $field, string $error) {
    filledBlockerForm($this->ana, $this->feature, ['answerType' => 'options', 'options' => $options])->call('submit')
        ->assertHasErrors($field)->assertSet('step', 2)->assertSee($error);

    expect(Blocker::query()->count())->toBe(0);
})->with([
    'una' => [options('Todas'), 'options', 'Escribe dos opciones como mínimo. Si solo hay una, pide una respuesta libre.'],
    'seis' => [options('1', '2', '3', '4', '5', '6'), 'options', 'Son demasiadas opciones: cinco como máximo.'],
    'dos iguales' => [options('Todas', 'Otra', ' todas '), 'options', 'Hay dos opciones iguales. Cambia o quita una.'],
    'dos recomendadas' => [options('*Todas', '*Ninguna'), 'options', 'Recomienda solo una opción, o ninguna.'],
    'dos iguales con un carácter que no se ve' => [options('Todas', "Todas\u{200B}"), 'options', 'Hay dos opciones iguales. Cambia o quita una.'],
    'dos iguales con una nota sin cabeza, que no se ve' => [options('Todas', "To\u{1D159}das"), 'options', 'Hay dos opciones iguales. Cambia o quita una.'],
    'dos iguales solo para la base de datos' => [options("\u{0130}", 'i'), 'options', 'Hay dos opciones iguales. Cambia o quita una.'],
    'dos iguales con otra minúscula final' => [options('ΟΔΟΣ', 'οδοσ'), 'options', 'Hay dos opciones iguales. Cambia o quita una.'],
    'una vacía' => [options('Todas', ' '), 'options.1', 'Falta escribir esto.'],
    'una con solo una nota sin cabeza' => [options('Todas', "\u{1D159}"), 'options.1', 'Falta escribir esto.'],
]);

test('CA-77: el área y la fecha se pueden sugerir', function () {
    $legal = area($this->organization, 'Legal', $this->admin);
    filledBlockerForm($this->ana, $this->feature, ['suggestedAreaId' => (string) $legal->id, 'suggestedDeadline' => '2027-01-01'])->call('submit')->assertHasNoErrors();
    filledBlockerForm($this->ana, $this->feature, ['stopped' => 'Sin sugerencias'])->call('submit')->assertHasNoErrors();

    [$with, $without] = Blocker::query()->orderBy('id')->get();
    expect($with->suggested_area_id)->toBe($legal->id)->and($with->suggested_deadline?->format('Y-m-d'))->toBe('2027-01-01')
        ->and($without->suggested_area_id)->toBeNull()->and($without->suggested_deadline)->toBeNull();
    foreach ([$with, $without] as $blocker) {
        expect($blocker->status)->toBe(BlockerStatus::PendingApproval);
    }
    $this->actingAs($this->leader)->get("/bloqueos/{$with->id}")
        ->assertSeeInOrder(['Sugerencias', 'Área sugerida', 'Legal', 'Fecha sugerida', '1 de enero de 2027']);
    $this->get("/bloqueos/{$without->id}")->assertSeeInOrder(['Área sugerida', 'Ninguna', 'Fecha sugerida', 'Ninguna']);
    Mail::assertNothingOutgoing();
});

test('RF-05: una fecha sugerida que ya ha pasado se rechaza', function (string $date) {
    filledBlockerForm($this->ana, $this->feature, ['suggestedDeadline' => $date])->call('submit')
        ->assertHasErrors('suggestedDeadline')->assertSet('step', 2)->assertSeeHtml('id="suggestedDeadline-error"');

    expect(Blocker::query()->count())->toBe(0);
})->with(['hoy' => '2026-12-31', 'ayer' => '2026-12-30', 'no es una fecha' => 'mañana', 'un día que no existe' => '2027-02-30']);

test('RF-05: el día de hoy es el de España', function () {
    // En España ya es 1 de enero.
    $this->travelTo('2026-12-31 23:30:00 UTC');
    filledBlockerForm($this->ana, $this->feature, ['suggestedDeadline' => '2027-01-01'])->call('submit')->assertHasErrors('suggestedDeadline')
        ->set('suggestedDeadline', '2027-01-02')->call('submit')->assertHasNoErrors();

    expect(Blocker::query()->count())->toBe(1);
});

test('RF-05: antes de enviarlo se revisa', function () {
    $legal = area($this->organization, 'Legal');
    $form = filledBlockerForm($this->ana, $this->feature, [
        'answerType' => 'options', 'options' => options('Todas', '*Ninguna'), 'suggestedAreaId' => (string) $legal->id, 'suggestedDeadline' => '2027-02-15',
    ])->call('next')->call('next')->assertSet('step', 3)->assertSee('Revisar y enviar');

    foreach (['Pago con tarjeta', 'La pantalla de pago', 'El pago con tarjeta se retrasa.', '¿Qué tarjetas se admiten?', 'Cada marca tiene su comisión.', 'Todas', 'Ninguna', 'Recomendada', 'Legal', '15 de febrero de 2027'] as $text) {
        $form->assertSee($text);
    }
    expect(Blocker::query()->count())->toBe(0);

    $form->call('back', 1)->assertSet('step', 1)->assertSet('stopped', 'La pantalla de pago')->set('stopped', 'La pantalla de cobro')
        ->call('next')->assertSet('step', 2)->assertSet('decision', '¿Qué tarjetas se admiten?')->assertSet('options', options('Todas', '*Ninguna'))
        ->call('next')->assertSee('La pantalla de cobro')->call('submit');
    expect(Blocker::query()->sole()->stopped)->toBe('La pantalla de cobro');
});

test('RF-05: volver no salta pasos hacia delante', function () {
    blockerForm($this->ana, $this->project)->call('back', 3)->assertSet('step', 1)->call('back', -4)->assertSet('step', 1);
});

test('RF-05: enviarlo dos veces crea uno solo', function () {
    $form = filledBlockerForm($this->ana, $this->feature)->call('submit');
    $blocker = Blocker::query()->sole();
    expect(session('status'))->toBe('El bloqueo se ha enviado y queda por aprobar.');
    $before = everythingBlocked();

    // El mismo formulario otra vez: lleva al que ya hay.
    $form->call('submit')->assertRedirect("/bloqueos/{$blocker->id}");
    expect(everythingBlocked())->toEqual($before);

    // Otro formulario sí crea otro.
    filledBlockerForm($this->ana, $this->feature)->call('submit');
    expect(Blocker::query()->count())->toBe(2);
});

test('RF-05: repetir un envío con otro texto lleva al que ya existe', function () {
    $form = filledBlockerForm($this->ana, $this->feature)->call('submit');
    $blocker = Blocker::query()->sole();
    $before = everythingBlocked();

    $form->set('stopped', 'Otra cosa')->call('submit')->assertRedirect("/bloqueos/{$blocker->id}");
    expect(everythingBlocked())->toEqual($before)
        ->and(session('status'))->toBe('Este bloqueo ya se había enviado, y no se ha creado otro. Comprueba que pone lo que querías.');
});

test('RF-05: repetir al día siguiente un envío que ya se guardó lleva a él, aunque su fecha haya pasado', function () {
    // La respuesta se perdió, y quien lo envió lo intenta otra vez.
    $this->travelTo('2026-12-31 22:30:00 UTC');
    $form = filledBlockerForm($this->ana, $this->feature)->set('suggestedDeadline', '2027-01-01')->call('submit')->assertHasNoErrors();
    $blocker = Blocker::query()->sole();
    $before = everythingBlocked();

    $this->travelTo('2026-12-31 23:30:00 UTC');
    $form->call('submit')->assertHasNoErrors()->assertRedirect("/bloqueos/{$blocker->id}");
    expect(everythingBlocked())->toEqual($before);
});

test('RF-05: el envío de otra persona no se puede repetir ni ver', function () {
    $blocker = blocker($this->leader, $this->feature);
    $before = everythingBlocked();

    expect(fn () => blocker($this->ana, $this->feature, submissionId: $blocker->submission_id))->toThrow(ModelNotFoundException::class)
        ->and(everythingBlocked())->toEqual($before);
});

test('RF-05: solo se crea en un proyecto propio', function () {
    $other = project($this->admin, $this->leader, name: 'Web');
    $otherFeature = feature($other, 'La de otro proyecto');
    [$south, $southAdmin] = orgAdmin('Tienda Sur');
    $foreignFeature = feature(project($southAdmin, $southAdmin, name: 'Sur'), 'La del sur');
    $foreignArea = area($south, 'Área del sur');
    $before = everythingBlocked();

    // Sin rol, ni el formulario se abre.
    blockerForm($this->ana, $other)->assertForbidden();
    $this->actingAs($this->ana)->get("/proyectos/{$other->id}/bloqueos/nuevo")->assertForbidden();
    $this->get("/proyectos/{$foreignFeature->project_id}/bloqueos/nuevo")->assertNotFound();
    // Desde el del propio, cambiando a mano lo elegido.
    filledBlockerForm($this->ana, $this->feature, ['featureId' => (string) $otherFeature->id])->call('submit')->assertForbidden();
    filledBlockerForm($this->ana, $this->feature, ['featureId' => (string) $foreignFeature->id])->call('submit')->assertNotFound();
    filledBlockerForm($this->ana, $this->feature, ['suggestedAreaId' => (string) $foreignArea->id])->call('submit')->assertNotFound();
    filledBlockerForm($this->ana, $this->feature, ['suggestedAreaId' => 'legal'])->call('submit')->assertNotFound();
    // Y el caso de uso, sin pantalla.
    $create = app(CreateBlocker::class);
    $id = '0b7f0f0e-6f7e-4b5c-9f3a-2f6f1f0c1a11';
    expect(fn () => $create->handle($this->ana, $other->id, $id, newBlocker($otherFeature)))->toThrow(AuthorizationException::class)
        ->and(fn () => $create->handle($this->ana, $foreignFeature->project_id, $id, newBlocker($foreignFeature)))->toThrow(ModelNotFoundException::class)
        ->and(everythingBlocked())->toEqual($before);
});

test('RF-05: una feature de otro proyecto propio no se encuentra en este', function () {
    $otherFeature = feature(project($this->admin, $this->leader, name: 'Web'), 'La de otro proyecto');
    $before = everythingBlocked();

    filledBlockerForm($this->leader, $this->feature, ['featureId' => (string) $otherFeature->id])->call('submit')->assertNotFound();
    expect(everythingBlocked())->toEqual($before);
});

test('RF-05: ver un proyecto no basta para crear en él', function () {
    // Los tres roles iniciales pueden las dos cosas: hace falta uno que solo vea.
    $permission = DB::table('permissions')->where('name', 'view_dashboard')->value('id');
    $role = DB::table('roles')->insertGetId(['project_id' => $this->project->id, 'name' => 'solo_ver', 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()]);
    DB::table('role_has_permissions')->insert(['permission_id' => $permission, 'role_id' => $role]);
    DB::table('model_has_roles')->where('model_id', $this->ana->id)->update(['role_id' => $role]);
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    $before = everythingBlocked();

    blockerForm($this->ana, $this->project)->assertForbidden();
    $this->actingAs($this->ana)->get("/proyectos/{$this->project->id}/bloqueos/nuevo")->assertForbidden();
    $this->get("/features/{$this->feature->id}")->assertForbidden();
    $this->post("/proyectos/{$this->project->id}/features", ['name' => 'Otra'])->assertForbidden();
    // Y los casos de uso, sin pantalla.
    expect(fn () => blocker($this->ana, $this->feature))->toThrow(AuthorizationException::class)
        ->and(fn () => app(CreateFeature::class)->handle($this->ana, $this->project->id, new FeatureDetails('Otra')))->toThrow(AuthorizationException::class)
        ->and(fn () => app(UpdateFeature::class)->handle($this->ana, $this->feature->id, $this->feature->details(), new FeatureDetails('Otra')))->toThrow(AuthorizationException::class)
        ->and(everythingBlocked())->toEqual($before);
});

test('RF-05: el resumen no enseña el nombre de una feature o de un área que no son suyas', function () {
    [$south, $southAdmin] = orgAdmin('Tienda Sur');
    $foreignFeature = feature(project($southAdmin, $southAdmin, name: 'Sur'), 'La del sur');
    $area = area($south, 'Área del sur');

    filledBlockerForm($this->ana, $this->feature, ['featureId' => (string) $foreignFeature->id, 'suggestedAreaId' => (string) $area->id])
        ->call('next')->call('next')->assertDontSee('La del sur')->assertDontSee('Área del sur');
});

test('RF-05: el proyecto, el envío y el paso no se cambian desde el navegador', function (string $property, mixed $value) {
    $form = blockerForm($this->ana, $this->project);

    expect(fn () => $form->set($property, $value))->toThrow(CannotUpdateLockedPropertyException::class);
})->with([['projectId', 1], ['submissionId', 'otro'], ['step', 3], ['creatingFeature', true]]);

test('RF-05: quien deja el proyecto o pierde la cuenta con el formulario abierto no crea nada', function (string $what, string $action) {
    $form = filledBlockerForm($this->ana, $this->feature, ['newFeature' => ['name' => 'Avisos', 'target_date' => '', 'task_url' => '']])->call('startFeature');
    $before = everythingBlocked();
    if ($what === 'sale') {
        DB::table('model_has_roles')->where('model_id', $this->ana->id)->delete();
    } else {
        $this->ana->forceFill(['activated_at' => null, 'password' => null, 'deactivated_at' => now()])->save();
        DB::table('model_has_roles')->where('model_id', $this->ana->id)->delete();
    }

    $form->call($action)->assertForbidden();
    expect(everythingBlocked())->toEqual($before);
})->with(['sale', 'se desactiva'])->with(['submit', 'createFeature', 'next']);

test('RF-05: lo pedido con una cuenta que ha cambiado mientras tanto no se guarda', function (array $change) {
    // La petición ya se había autenticado con la cuenta de antes. Conserva su rol: lo que falla es la cuenta.
    $before = everythingBlocked();
    DB::table('people')->where('id', $this->ana->id)->update($change);

    expect(fn () => blocker($this->ana, $this->feature))->toThrow(AuthorizationException::class)
        ->and(everythingBlocked())->toEqual($before);
})->with([
    'sin activar' => [['activated_at' => null]],
    'con otra contraseña' => [['password' => 'otra-huella']],
]);

test('RF-05: lo que llega cambiado a mano no rompe el formulario', function (mixed $options) {
    filledBlockerForm($this->ana, $this->feature, ['answerType' => 'options', 'options' => $options])->call('submit')->assertHasErrors()->assertOk();

    expect(Blocker::query()->count())->toBe(0);
})->with([
    'textos sueltos' => [['a', 'b']],
    'listas dentro' => [[['text' => ['a'], 'recommended' => 'sí'], ['text' => null]]],
    'nada' => [[]],
    'cientos' => [array_fill(0, 300, ['text' => 'a', 'recommended' => true])],
]);

test('RF-05: una fecha cambiada a mano en el resumen se rechaza como las demás', function () {
    filledBlockerForm($this->ana, $this->feature)->call('next')->call('next')->assertSet('step', 3)
        ->set('suggestedDeadline', 'mal')->assertOk()->call('submit')->assertHasErrors('suggestedDeadline')->assertSet('step', 2);
    expect(Blocker::query()->count())->toBe(0);
});

test('RF-05: se añaden y se quitan opciones entre dos y cinco', function () {
    $form = blockerForm($this->ana, $this->project)->set('options', options('Una', 'Dos'))->call('removeOption', 0)->assertCount('options', 2);
    foreach ([3, 4, 5, 5] as $count) {
        $form->call('addOption')->assertCount('options', $count);
    }

    $form->set('options.2.text', 'Tres')->call('removeOption', 0)->assertCount('options', 4)
        ->assertSet('options.0.text', 'Dos')->assertSet('options.1.text', 'Tres')->assertDispatched('focus-field', id: 'options');
});

test('RF-03: una feature se crea sin salir del formulario del bloqueo', function () {
    $form = blockerForm($this->ana, $this->project)->set(['stopped' => 'La pantalla', 'consequence' => 'Se retrasa'])
        ->call('startFeature')->assertSee('Nueva feature')
        ->set('newFeature.name', 'pago con tarjeta')->call('createFeature')->assertHasErrors('newFeature.name')->assertSee('Ya hay una feature con ese nombre')
        ->set('newFeature.task_url', 'http://a.example')->set('newFeature.name', 'Avisos')->call('createFeature')->assertHasErrors('newFeature.task_url');
    expect(Feature::query()->count())->toBe(1);

    $form->set('newFeature.task_url', '')->call('createFeature')->assertHasNoErrors()->assertDontSee('Crear y elegir');

    $feature = Feature::query()->where('name', 'Avisos')->sole();
    $form->assertSet('featureId', (string) $feature->id)->assertSet('stopped', 'La pantalla')->assertSet('consequence', 'Se retrasa')
        ->call('next')->assertHasNoErrors()->assertSet('step', 2);
    expect($feature->project_id)->toBe($this->project->id);
});

test('RF-03: dejar de crear la feature no pierde lo demás', function () {
    blockerForm($this->ana, $this->project)->set('stopped', 'La pantalla')->call('startFeature')->set('newFeature.name', 'Avisos')->call('cancelFeature')
        ->assertDontSee('Crear y elegir')->assertSet('newFeature.name', '')->assertSet('stopped', 'La pantalla');
    expect(Feature::query()->count())->toBe(1);
});

test('RNF-04: lo que se escribe se enseña como texto', function () {
    $html = fn (string $where): string => "<img src=x onerror=alert('{$where}')>{{ 7*7 }}";
    $feature = feature($this->project, $html('feature'));
    $data = ['stopped' => $html('parado'), 'decision' => $html('decisión'), 'context' => $html('contexto'), 'consequence' => $html('consecuencia'),
        'answerType' => 'options', 'options' => [['text' => $html('opción'), 'recommended' => true], ['text' => 'Otra', 'recommended' => false]]];
    $form = filledBlockerForm($this->ana, $feature, $data)->call('next')->call('next')->assertSet('step', 3);
    $summary = $form->html(stripInitialData: true);
    $form->call('submit');
    $blocker = Blocker::query()->sole();
    $detail = (string) $this->actingAs($this->leader)->get("/bloqueos/{$blocker->id}")->assertOk()->getContent();
    $home = (string) $this->get("/proyectos/{$this->project->id}")->assertOk()->getContent();

    foreach ([[$summary, ['feature', 'parado', 'decisión', 'contexto', 'consecuencia', 'opción']], [$detail, ['feature', 'parado', 'decisión', 'contexto', 'consecuencia', 'opción']], [$home, ['feature', 'parado']]] as [$page, $places]) {
        expect($page)->not->toContain('<img src=x');
        foreach ($places as $place) {
            expect($page)->toContain(e($html($place)));
        }
    }
    expect($blocker->context)->toBe($html('contexto'));
});

test('RNF-04: un texto demasiado largo se rechaza', function (string $field, int $max, int $step) {
    filledBlockerForm($this->ana, $this->feature, [$field => str_repeat('ñ', $max + 1)])->call('submit')
        ->assertHasErrors($field)->assertSee((string) $max)->assertSet($field, str_repeat('ñ', $max + 1))->assertSet('step', $step);
    expect(Blocker::query()->count())->toBe(0);

    filledBlockerForm($this->ana, $this->feature, [$field => str_repeat('ñ', $max)])->call('submit')->assertHasNoErrors();
    expect(Blocker::query()->count())->toBe(1);
})->with([['stopped', 120, 1], ['consequence', 2000, 1], ['decision', 2000, 2], ['context', 2000, 2]]);

test('RNF-04: una opción demasiado larga se rechaza', function () {
    $with = fn (int $length): array => ['answerType' => 'options', 'options' => options('Todas', str_repeat('ñ', $length))];
    filledBlockerForm($this->ana, $this->feature, $with(201))->call('submit')->assertHasErrors('options.1')->assertSee('200')->assertSet('options.1.text', str_repeat('ñ', 201));
    expect(Blocker::query()->count())->toBe(0);

    filledBlockerForm($this->ana, $this->feature, $with(200))->call('submit')->assertHasNoErrors();
    expect(Blocker::query()->count())->toBe(1);
});

test('RF-05: hasta que carga su JavaScript, el formulario no deja escribir ni enviar', function () {
    // Con una red lenta, lo enviado antes de tiempo se lo lleva el navegador a una dirección que no lo admite, y se pierde.
    $form = blockerForm($this->ana, $this->project);
    expect($form->html())->toMatch('/<fieldset[^>]* disabled/')->toContain('El formulario se está cargando.');

    // Lo activa el guion, y lo que llega después del servidor no lo vuelve a desactivar.
    expect($form->call('next')->html())->not->toMatch('/<fieldset[^>]* disabled/')->not->toContain('El formulario se está cargando.');
});

test('RNF-11: el formulario pide no escribir datos delicados', function () {
    $warning = 'No escribas contraseñas, claves ni datos personales: una parte se hará pública para toda la organización.';
    $this->actingAs($this->ana)->get("/proyectos/{$this->project->id}/bloqueos/nuevo")->assertOk()->assertSee($warning);

    filledBlockerForm($this->ana, $this->feature)->assertSee($warning)->call('next')->assertSet('step', 2)->assertSee($warning)->call('next')->assertSet('step', 3)->assertSee($warning);
    // Y al corregirlo.
    $blocker = blocker($this->ana, $this->feature);
    asPerson($this, $this->ana)->get("/bloqueos/{$blocker->id}/corregir")->assertOk()->assertSee($warning);
});

test('RF-05: el proyecto enseña sus bloqueos por aprobar, el más antiguo primero', function () {
    $home = "/proyectos/{$this->project->id}";
    $this->actingAs($this->ana)->get($home)->assertSee('No hay ningún bloqueo por aprobar.');
    blocker($this->ana, $this->feature, ['stopped' => 'El primero']);
    $this->travelTo('2027-01-02 10:00:00 UTC');
    blocker($this->leader, $this->feature, ['stopped' => 'El segundo']);
    $resolved = blocker($this->leader, $this->feature, ['stopped' => 'Uno resuelto']);
    DB::table('blockers')->where('id', $resolved->id)->update(['status' => 'resolved']);
    blocker($this->leader, feature(project($this->admin, $this->leader, name: 'Web')), ['stopped' => 'El de otro proyecto']);

    // El resuelto va aparte, con los demás.
    $this->get($home)->assertSeeInOrder(['Por aprobar', 'El primero', 'Lo creó Ana', 'El segundo', 'Lo creó Leo', 'Los demás', 'Uno resuelto', 'Resuelto'])
        ->assertDontSee('El de otro proyecto')->assertDontSee('No hay ningún bloqueo');
});

test('RF-05: la página del proyecto no hace una consulta por cada bloqueo', function () {
    $count = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($this->ana)->get("/proyectos/{$this->project->id}")->assertOk();

        return count(DB::getQueryLog());
    };
    blocker($this->ana, $this->feature);
    $one = $count();
    foreach (range(1, 4) as $index) {
        blocker($this->leader, feature($this->project, "Feature {$index}"));
    }

    expect($count())->toBe($one);
});

test('RF-05: Livewire solo lleva al navegador lo que se escribe y qué se está haciendo', function () {
    $snapshot = json_decode((string) json_encode(filledBlockerForm($this->ana, $this->feature)->snapshot), true);

    expect(array_keys($snapshot['data']))->toEqualCanonicalizing([
        'projectId', 'blockerId', 'version', 'submissionId', 'suggested', 'step', 'creatingFeature', 'featureId', 'stopped', 'consequence', 'decision', 'context', 'answerType',
        'options', 'suggestedAreaId', 'suggestedDeadline', 'newFeature', 'approveNow', 'areaId', 'personId', 'summary', 'deadline', 'seenFeatures', 'renames',
    ]);
});

test('RNF-04: una opción igual que otra se rechaza también en la base de datos', function () {
    $blocker = blocker($this->ana, $this->feature, ['options' => [new AnswerOption('Todas', false), new AnswerOption('Ninguna', false)]]);
    expect(fn () => $blocker->options()->create(['organization_id' => $blocker->organization_id, 'position' => 3, 'text' => 'TODAS']))->toThrow(Exception::class, 'blocker_options_text_unique');
});
