<?php

// El líder y su suplente añaden miembros a su proyecto (RF-01), desde su página.

use App\Application\Projects\AddMember;
use App\Domain\Projects\Team;
use App\Infrastructure\Access\Person;
use Dom\Element;
use Dom\HTMLDocument;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

require_once __DIR__.'/../SignsIn.php';
require_once __DIR__.'/../Projects.php';

const NOT_ADDED = 'No se puede añadir a esa persona. Elige a otra de la lista.';

beforeEach(function () {
    $this->travelTo('2026-12-31 10:00:00 UTC');
});

/** @return array<string, string> Las personas que ofrece la página para añadir, como se leen. */
function candidates(TestResponse $page): array
{
    $options = HTMLDocument::createFromString((string) $page->getContent(), LIBXML_NOERROR)->querySelectorAll('select[name=person] option:not([value=""])');

    return array_column(array_map(fn (Element $option): array => [$option->getAttribute('value'), trim((string) $option->textContent)], iterator_to_array($options, false)), 1, 0);
}

test('RF-01: el líder y su suplente añaden miembros a su proyecto', function () {
    [$organization, $admin] = orgAdmin();
    [$ana, $leo, $mar, $paz] = array_map(fn (string $name): Person => member($organization, ['name' => $name]), ['Ana', 'Leo', 'Mar', 'Paz']);
    $project = project($admin, $ana, $leo);
    $url = "/proyectos/{$project->id}";

    asPerson($this, $ana)->post("{$url}/miembros", ['person' => (string) $mar->id])->assertRedirect($url)->assertSessionHasNoErrors();
    $page = $this->get($url)->assertSee('Mar ya está en el proyecto.');
    expect(candidates($page))->not->toHaveKey($mar->id);
    asPerson($this, $leo)->post("{$url}/miembros", ['person' => (string) $paz->id])->assertRedirect($url)->assertSessionHasNoErrors();

    expect(rolesOf($project))->toBe([$ana->id => 'leader', $leo->id => 'deputy', $mar->id => 'member', $paz->id => 'member'])
        ->and(ownProjects($this, $mar))->toBe(['App de reservas' => 'Miembro'])
        ->and(ownProjects($this, $paz))->toBe(['App de reservas' => 'Miembro']);
});

test('RF-01: al añadir solo se ven nombres y áreas', function () {
    // Se ofrecen por orden alfabético, no por el de llegada.
    [$organization, $admin] = orgAdmin(admin: ['name' => 'Zoe']);
    [$ana, $leo, $mar] = array_map(
        fn (string $name): Person => member($organization, ['name' => $name, 'email' => strtolower($name).'@tienda.example']),
        ['Ana', 'Leo', 'Mar'],
    );
    member($organization, ['name' => 'Pendiente', 'email' => 'pendiente@tienda.example'], activated: false);
    member($organization, ['name' => 'Desactivada', 'email' => 'ida@tienda.example', 'password' => null, 'deactivated_at' => now()], activated: false);
    area($organization, 'Legal', $mar, $ana);
    area($organization, 'Diseño', $mar);
    $project = project($admin, $ana, members: [$leo]);
    project($admin, $mar, name: 'Otro proyecto');

    $page = $this->actingAs($ana)->get("/proyectos/{$project->id}")->assertOk();

    expect(candidates($page))->toBe([$mar->id => 'Mar (Diseño, Legal)', $admin->id => 'Zoe (sin área)']);
    foreach (['@tienda.example', 'Otro proyecto', 'Pendiente', 'Desactivada'] as $hidden) {
        $page->assertDontSee($hidden);
    }
});

test('RF-01: solo se añade a quien tiene la cuenta activada en la organización', function (string $who) {
    [$organization, $admin] = orgAdmin();
    [$south] = orgAdmin('Tienda Sur');
    [$ana, $leo, $mar] = [member($organization), member($organization), member($organization)];
    $project = project($admin, $ana, $leo, [$mar]);
    $person = match ($who) {
        'sin activar' => member($organization, activated: false),
        'desactivada' => member($organization, ['password' => null, 'deactivated_at' => now()], activated: false),
        'quien lo lidera' => $ana,
        'quien lo suple' => $leo,
        'un miembro' => $mar,
        'de otra organización' => member($south),
    };
    $before = everythingWithProjects();
    $url = "/proyectos/{$project->id}";

    $response = $this->actingAs($ana)->post("{$url}/miembros", ['person' => (string) $person->id]);

    if ($who === 'de otra organización') {
        $response->assertNotFound();
    } else {
        // Las dos primeras, con las mismas palabras: no se dice quién está sin activar.
        $message = in_array($who, ['sin activar', 'desactivada'], true) ? NOT_ADDED : 'Esa persona ya está en el proyecto.';
        $response->assertRedirect($url);
        $this->get($url)->assertSee('id="person-error">'.$message, false)->assertSee('No se ha guardado.');
    }
    expect(everythingWithProjects())->toBe($before);
})->with(['sin activar', 'desactivada', 'quien lo lidera', 'quien lo suple', 'un miembro', 'de otra organización']);

test('RF-01: un miembro no añade a nadie', function () {
    [$organization, $admin] = orgAdmin();
    [$ana, $mar, $paz] = [member($organization), member($organization), member($organization, ['name' => 'Paz'])];
    $project = project($admin, $ana, members: [$mar]);
    $before = everythingWithProjects();
    $url = "/proyectos/{$project->id}";

    $page = $this->actingAs($mar)->get($url)->assertOk()->assertDontSee('Añadir')->assertDontSee('Paz');
    expect(candidates($page))->toBe([]);
    $this->post("{$url}/miembros", ['person' => (string) $paz->id])->assertForbidden();
    // También sin datos que valgan: el permiso se mira antes.
    $this->post("{$url}/miembros")->assertForbidden();

    expect(everythingWithProjects())->toBe($before);
});

test('RF-02: administrar la organización no deja añadir miembros a un proyecto', function (string $who) {
    [$organization, $admin] = orgAdmin();
    [$ana, $paz] = [member($organization), member($organization)];
    $project = project($admin, $ana, members: $who === 'como miembro' ? [$admin] : []);
    $before = everythingWithProjects();

    $this->actingAs($admin)->post("/proyectos/{$project->id}/miembros", ['person' => (string) $paz->id])->assertForbidden();

    expect(everythingWithProjects())->toBe($before);
})->with(['sin rol en él', 'como miembro']);

test('CA-47: no se añade a nadie al proyecto de otra organización, que no existe', function () {
    [, $admin] = orgAdmin();
    project($admin, $admin);
    [, $southAdmin] = orgAdmin('Tienda Sur');
    $foreign = project($southAdmin, $southAdmin, name: 'Secreto del sur');
    $before = everythingWithProjects();

    // También sin datos que valgan: no se dice que existe.
    foreach ([['person' => (string) $admin->id], []] as $data) {
        $this->actingAs($admin)->post("/proyectos/{$foreign->id}/miembros", $data)->assertNotFound();
    }

    expect(everythingWithProjects())->toBe($before);
});

test('RF-01: lo que no se puede leer al añadir se rechaza sin romper la página', function (array $data) {
    [$organization, $admin] = orgAdmin();
    member($organization);
    $project = project($admin, $admin);
    $before = everythingWithProjects();
    $url = "/proyectos/{$project->id}";

    $this->actingAs($admin)->post("{$url}/miembros", $data)->assertRedirect($url);
    // El formulario sale abierto y con el foco en el campo.
    $form = HTMLDocument::createFromString((string) $this->get($url)->assertOk()->getContent(), LIBXML_NOERROR);

    expect($form->querySelector('details[open] select[name=person][autofocus]'))->not->toBeNull()
        ->and($form->querySelector('#person-error')?->textContent)->toBe('Elige a quién añadir.')
        ->and(everythingWithProjects())->toBe($before);
})->with([
    'sin elegir' => [['person' => '']], 'sin el campo' => [[]], 'con letras' => [['person' => 'abc']],
    'en una lista' => [['person' => ['1']]], 'con más cifras de las que caben' => [['person' => str_repeat('9', 19)]],
]);

test('RF-01: el líder no añade al miembro 981', function () {
    [$organization, $admin] = orgAdmin();
    [$ana, $leo, $mar, $paz] = [member($organization), member($organization), member($organization), member($organization)];
    $project = project($admin, $ana, $leo);
    fillWithMembers($organization, $project, 979);
    $url = "/proyectos/{$project->id}";
    $this->actingAs($ana)->post("{$url}/miembros", ['person' => (string) $mar->id])->assertSessionHasNoErrors();
    expect(count(array_keys(rolesOf($project), 'member')))->toBe(980);
    $before = everythingWithProjects();

    $this->post("{$url}/miembros", ['person' => (string) $paz->id])->assertRedirect($url)
        ->assertSessionHasErrors(['person' => 'No cabe nadie más: un proyecto tiene 980 miembros como máximo.'], null, 'member');

    expect(everythingWithProjects())->toBe($before);
    // Ya no se ofrece a nadie, y quien administra lo puede seguir cambiando.
    $page = $this->get($url)->assertSee('No cabe nadie más: un proyecto tiene 980 miembros como máximo.');
    expect(candidates($page))->toBe([]);
    // Ya no hay ningún campo que señalar: el aviso dice qué pasa.
    $this->followingRedirects()->post("{$url}/miembros", ['person' => (string) $paz->id])->assertOk()->assertDontSee('Revisa el campo señalado');
    $roles = rolesOf($project);
    $members = array_map(strval(...), array_keys($roles, 'member'));
    asPerson($this, $admin)->post("/configuracion/proyectos/{$project->id}", [
        'name' => 'Reservas', 'leader' => (string) $ana->id, 'deputy' => (string) $leo->id, 'members' => $members,
        'current_name' => 'App de reservas', 'current_leader' => (string) $ana->id, 'current_deputy' => (string) $leo->id, 'current_members' => implode(',', $members),
    ])->assertSessionHasNoErrors();
    expect($project->fresh()->name)->toBe('Reservas')->and(rolesOf($project))->toBe($roles);
});

test('RF-01: el máximo de miembros cabe en lo que PHP admite de un formulario', function () {
    // Con menos sitio, el formulario de quien administra llegaría recortado.
    expect((int) ini_get('max_input_vars'))->toBeGreaterThanOrEqual(Team::MAX_MEMBERS + 20);
});

test('RF-01: sin nadie a quien añadir se explica', function () {
    [$organization, $admin] = orgAdmin();
    $project = project($admin, $admin);
    member($organization, activated: false);

    $this->actingAs($admin)->get("/proyectos/{$project->id}")
        ->assertSee('No hay nadie más a quien añadir. Solo se puede añadir a quien ya ha activado su cuenta.');
});

// Sin las pantallas delante: el caso de uso no se fía de que ya se haya mirado.
test('RF-01: añadir a un miembro comprueba por sí mismo quién lo pide', function (string $who, string $refusal) {
    [$organization, $admin] = orgAdmin();
    [, $southAdmin] = orgAdmin('Tienda Sur');
    [$ana, $mar, $paz] = [member($organization), member($organization), member($organization)];
    $project = project($admin, $ana, members: [$mar]);
    project($southAdmin, $southAdmin);
    $actor = match ($who) {
        'un miembro' => $mar, 'quien administra' => $admin, 'quien administra HoldBy' => holdByAdmin(), 'el líder de otra organización' => $southAdmin,
        'el líder, con otra contraseña' => $ana,
    };
    if ($who === 'el líder, con otra contraseña') {
        DB::table('people')->where('id', $ana->id)->update(['password' => 'cambiada']);
    }
    $before = everythingWithProjects();

    expect(fn () => app(AddMember::class)->handle($actor, $project->id, $paz->id))->toThrow($refusal)
        ->and(everythingWithProjects())->toBe($before);
})->with([
    'un miembro' => ['un miembro', AuthorizationException::class],
    'quien administra' => ['quien administra', AuthorizationException::class],
    'quien administra HoldBy' => ['quien administra HoldBy', AuthorizationException::class],
    'el líder de otra organización' => ['el líder de otra organización', ModelNotFoundException::class],
    'el líder, con otra contraseña' => ['el líder, con otra contraseña', AuthorizationException::class],
]);

test('RF-01: la página del proyecto no hace una consulta por cada persona', function () {
    [$organization, $admin] = orgAdmin();
    $project = project($admin, $admin);
    $count = function () use ($admin, $project): int {
        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->actingAs($admin)->get("/proyectos/{$project->id}")->assertOk();

        return count(DB::getQueryLog());
    };
    area($organization, 'Legal', member($organization));
    // La primera vez se guardan en caché los permisos de cada rol.
    $count();
    $one = $count();
    area($organization, 'Diseño', member($organization), member($organization), member($organization));

    expect($count())->toBe($one);
});

test('RF-01: añadir toma la organización y después las personas, como todo lo demás', function () {
    [$organization, $admin] = orgAdmin();
    [$ana, $leo] = [member($organization), member($organization)];
    $project = project($admin, $ana);
    $steps = lockOrder();

    app(AddMember::class)->handle($ana, $project->id, $leo->id);

    expect($steps->getArrayCopy())->toBe(['bloquear organizations', 'bloquear people']);
});
