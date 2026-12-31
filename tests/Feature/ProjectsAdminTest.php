<?php

// El administrador crea y cambia los proyectos de su organización (RF-01), por las pantallas.

use App\Application\Projects\UpdateProject;
use App\Domain\Projects\ProjectRole;
use App\Domain\Projects\Team;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Projects\Project;
use App\Infrastructure\Projects\ProjectTeam;
use Dom\Element;
use Dom\HTMLDocument;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

require_once __DIR__.'/../SignsIn.php';
require_once __DIR__.'/../Projects.php';

const PROJECTS_URL = '/configuracion/proyectos';

beforeEach(function () {
    $this->travelTo('2026-12-31 10:00:00 UTC');
});

/** @return array<string, mixed> Lo que envía el formulario de un proyecto nuevo. */
function newProject(Person $leader, array $data = []): array
{
    return ['name' => 'App de reservas', 'leader' => (string) $leader->id, ...$data];
}

/** @return array<string, string> Lo que se veía al abrir el formulario, como lo envía: los miembros, en un solo campo. */
function asSeen(array $form): array
{
    return ['current_name' => $form['name'], 'current_leader' => $form['leader'], 'current_deputy' => $form['deputy'] ?? '', 'current_members' => implode(',', $form['members'])];
}

/** @return array<string, mixed> Lo que envía el formulario de un proyecto tal como está, con esos cambios. */
function projectForm(Project $project, array $data = []): array
{
    $roles = rolesOf($project);
    $ids = fn (string $role): array => array_map(strval(...), array_keys($roles, $role));
    $now = ['name' => $project->fresh()->name, 'leader' => $ids('leader')[0], 'deputy' => $ids('deputy')[0] ?? '', 'members' => $ids('member')];

    return [...$now, ...asSeen($now), ...$data];
}

/** El trozo de la lista que enseña ese proyecto. */
function projectRow(TestResponse $page, Project $project): string
{
    preg_match('#<li[^>]*data-project="'.$project->id.'".*?</section>\s*</li>#s', (string) $page->getContent(), $row);

    return $row[0] ?? throw new RuntimeException('El proyecto no está en la lista.');
}

/** @return list<string> Los identificadores de las personas que un campo del formulario deja elegir. */
function choices(TestResponse $page, string $field): array
{
    $document = HTMLDocument::createFromString((string) $page->getContent(), LIBXML_NOERROR);
    $found = $document->querySelectorAll($field === 'members' ? 'input[name="members[]"]' : "select[name={$field}] option:not([value=''])");

    return array_map(fn (Element $element): string => $element->getAttribute('value'), iterator_to_array($found, false));
}

/** @return array{name: string|null, leader: string|null, deputy: string|null, members: list<string>} Lo que enseña relleno el formulario. */
function filledForm(TestResponse $page, string $prefix = ''): array
{
    $document = HTMLDocument::createFromString((string) $page->getContent(), LIBXML_NOERROR);
    $value = fn (string $selector): ?string => $document->querySelector($selector)?->getAttribute('value');
    $all = fn (string $selector): array => array_map(fn (Element $element): string => $element->getAttribute('value'), iterator_to_array($document->querySelectorAll($selector), false));

    return $prefix === ''
        ? ['name' => $value('input[name=name]'), 'leader' => $value('select[name=leader] option[selected]'), 'deputy' => $value('select[name=deputy] option[selected]'), 'members' => $all('input[name="members[]"][checked]')]
        : ['name' => $value('input[name=current_name]'), 'leader' => $value('input[name=current_leader]'), 'deputy' => $value('input[name=current_deputy]'), 'members' => array_filter(explode(',', (string) $value('input[name=current_members]')), filled(...))];
}

test('CA-61: un proyecto se crea con sus personas', function () {
    [$organization, $admin] = orgAdmin();
    [$ana, $leo, $mar, $paz] = array_map(fn (string $name): Person => member($organization, ['name' => $name]), ['Ana', 'Leo', 'Mar', 'Paz']);
    $this->actingAs($admin)->get(PROJECTS_URL)->assertOk()
        ->assertSee('<title>Proyectos · HoldBy</title>', false)
        ->assertSee('Todavía no hay proyectos.');

    $this->post(PROJECTS_URL, newProject($ana, ['deputy' => (string) $leo->id, 'members' => [(string) $mar->id, (string) $paz->id]]))
        ->assertRedirect(PROJECTS_URL);

    $project = Project::query()->sole();
    expect([$project->organization_id, $project->name])->toBe([$organization->id, 'App de reservas'])
        ->and(rolesOf($project))->toBe([$ana->id => 'leader', $leo->id => 'deputy', $mar->id => 'member', $paz->id => 'member']);
    $page = $this->get(PROJECTS_URL)->assertSee('El proyecto se ha creado.')->assertDontSee('Todavía no hay proyectos.');
    expect(trim(preg_replace('/\s+/', ' ', strip_tags(projectRow($page, $project)))))
        ->toBe('App de reservas Lo lidera Ana Lo suple Leo Miembros Mar Paz');
    // Cada persona lo ve en «Mis proyectos» con su rol, y quien lo ha creado sin estar en él, no.
    expect(ownProjects($this, $ana))->toBe(['App de reservas' => 'Líder'])
        ->and(ownProjects($this, $leo))->toBe(['App de reservas' => 'Suplente'])
        ->and(ownProjects($this, $mar))->toBe(['App de reservas' => 'Miembro'])
        ->and(ownProjects($this, $paz))->toBe(['App de reservas' => 'Miembro'])
        ->and(ownProjects($this, $admin))->toBe([]);
});

test('CA-72: se puede elegir a quien aún no ha activado su cuenta', function () {
    [$organization, $admin] = orgAdmin();
    $pending = member($organization, ['name' => 'Ana', 'email' => 'ana@tienda.example'], activated: false);
    $this->actingAs($admin)->get(PROJECTS_URL)->assertSee('Ana (sin activar)');

    $this->post(PROJECTS_URL, newProject($pending))->assertRedirect(PROJECTS_URL);

    $project = Project::query()->sole();
    expect(rolesOf($project))->toBe([$pending->id => 'leader'])
        ->and(projectRow($this->get(PROJECTS_URL), $project))->toContain('Sin activar');
    $this->get(PROJECTS_URL."/{$project->id}")->assertSee('Ana (sin activar)');

    $pending->forceFill(['activated_at' => now(), 'first_activated_at' => now(), 'password' => 'contraseña-de-prueba'])->save();

    expect(projectRow($this->get(PROJECTS_URL), $project))->toContain('Ana')->not->toContain('Sin activar');
    $this->get(PROJECTS_URL."/{$project->id}")->assertDontSee('(sin activar)');
});

test('RF-01: dos proyectos de la misma organización no se llaman igual', function () {
    [$organization, $admin] = orgAdmin();
    $web = project($admin, $admin, name: 'Web de ayuda');
    project($admin, $admin);
    [, $otherAdmin] = orgAdmin('Tienda Sur');
    $this->actingAs($admin);
    $before = everythingWithProjects();
    $message = 'Ya hay un proyecto con ese nombre.';

    $this->post(PROJECTS_URL, newProject($admin, ['name' => 'app de reservas']))
        ->assertRedirect(PROJECTS_URL)->assertSessionHasErrors(['name' => $message], null, 'project');
    $url = PROJECTS_URL."/{$web->id}";
    $this->post($url, projectForm($web, ['name' => 'app de reservas']))->assertRedirect($url);
    $this->get($url)->assertSee("id=\"name-error\">{$message}", false)->assertSee('value="app de reservas"', false);
    expect(everythingWithProjects())->toBe($before);

    // Cambiar solo las mayúsculas del suyo sí se puede, y otra organización puede tener el mismo.
    $this->post($url, projectForm($web, ['name' => 'WEB de ayuda']))->assertRedirect(PROJECTS_URL)->assertSessionHasNoErrors();
    asPerson($this, $otherAdmin)->post(PROJECTS_URL, newProject($otherAdmin))->assertSessionHasNoErrors();
    expect(Project::query()->orderBy('id')->pluck('name')->all())->toBe(['WEB de ayuda', 'App de reservas', 'App de reservas']);
});

test('RF-01: el nombre de un proyecto tiene 255 caracteres como máximo', function () {
    [, $admin] = orgAdmin();
    $this->actingAs($admin);
    $message = 'Es demasiado largo: 255 caracteres como máximo.';

    $this->post(PROJECTS_URL, newProject($admin, ['name' => str_repeat('é', 255)]))->assertSessionHasNoErrors();
    $project = Project::query()->sole();
    $before = everythingWithProjects();

    $this->post(PROJECTS_URL, newProject($admin, ['name' => str_repeat('a', 256)]))->assertSessionHasErrors(['name' => $message], null, 'project');
    $this->post(PROJECTS_URL."/{$project->id}", projectForm($project, ['name' => str_repeat('a', 256)]))->assertSessionHasErrors(['name' => $message], null, 'project');

    expect(everythingWithProjects())->toBe($before);
});

test('RF-01: un nombre de proyecto vacío o que no se puede usar se rechaza', function (mixed $name, string $message) {
    [, $admin] = orgAdmin();
    $project = project($admin, $admin);
    $this->actingAs($admin);
    $before = everythingWithProjects();

    $this->post(PROJECTS_URL, newProject($admin, ['name' => $name]))->assertSessionHasErrors(['name' => $message], null, 'project');
    $this->post(PROJECTS_URL."/{$project->id}", projectForm($project, ['name' => $name]))->assertSessionHasErrors(['name' => $message], null, 'project');

    // La página de después no se rompe con lo que se envió.
    $this->get(PROJECTS_URL."/{$project->id}")->assertOk();
    expect(everythingWithProjects())->toBe($before);
})->with([
    'vacío' => ['', 'Escribe el nombre del proyecto.'],
    'con espacios' => [" \u{00A0}\u{200B} ", 'Escribe el nombre del proyecto.'],
    'una lista' => [['Web'], 'Escribe el nombre del proyecto.'],
    'con un byte nulo' => ["We\0b", 'Ese texto tiene caracteres que no se pueden usar.'],
]);

test('RF-02: un proyecto no se crea sin líder, y el formulario conserva lo escrito', function () {
    [$organization, $admin] = orgAdmin();
    [$ana, $leo] = [member($organization), member($organization)];
    $this->actingAs($admin);

    $this->post(PROJECTS_URL, ['name' => 'App de reservas', 'leader' => '', 'deputy' => (string) $ana->id, 'members' => [(string) $leo->id]])
        ->assertRedirect(PROJECTS_URL);

    $page = $this->get(PROJECTS_URL)->assertSee('id="leader-error">Elige quién lo lidera: un proyecto no puede quedarse sin nadie al frente.', false)->assertSee('No se ha guardado.');
    expect(filledForm($page))->toBe(['name' => 'App de reservas', 'leader' => null, 'deputy' => (string) $ana->id, 'members' => [(string) $leo->id]])
        ->and(Project::query()->count())->toBe(0);
});

test('RF-01: el líder no se quita sin elegir a otro', function () {
    [$organization, $admin] = orgAdmin();
    $project = project($admin, member($organization));
    $this->actingAs($admin);
    $before = everythingWithProjects();
    $url = PROJECTS_URL."/{$project->id}";

    $this->post($url, projectForm($project, ['leader' => '', 'name' => 'Otro nombre']))->assertRedirect($url);

    $this->get($url)->assertSee('id="leader-error">Elige quién lo lidera: un proyecto no puede quedarse sin nadie al frente.', false)
        ->assertSee('value="Otro nombre"', false);
    expect(everythingWithProjects())->toBe($before);
});

test('CA-62: al cambiar de líder, el anterior sigue como miembro, también en la base de datos', function (bool $ticked) {
    [$organization, $admin] = orgAdmin();
    [$ana, $leo, $mar] = [member($organization), member($organization), member($organization)];
    $project = project($admin, $ana, $mar, [$leo]);
    $this->actingAs($admin);

    // Quien ya era miembro sigue marcado en el formulario: no hay que desmarcarlo antes.
    $this->post(PROJECTS_URL."/{$project->id}", $form = projectForm($project, ['leader' => (string) $leo->id, 'members' => $ticked ? [(string) $leo->id] : []]))
        ->assertRedirect(PROJECTS_URL)->assertSessionHasNoErrors();

    expect(rolesOf($project))->toBe([$ana->id => 'member', $leo->id => 'leader', $mar->id => 'deputy'])
        ->and(permissionsIn($leo, $project))->toContain('approve_blockers')
        ->and(permissionsIn($ana, $project))->not->toContain('approve_blockers');

    // Enviarlo dos veces no es un conflicto ni cambia nada.
    $before = everythingWithProjects();
    $this->post(PROJECTS_URL."/{$project->id}", $form)->assertRedirect(PROJECTS_URL);
    expect(everythingWithProjects())->toBe($before);
})->with(['sin desmarcarlo' => [true], 'desmarcado' => [false]]);

test('RF-01: quien deja de suplir sigue como miembro', function (string $case) {
    [$organization, $admin] = orgAdmin();
    [$ana, $leo, $mar] = [member($organization), member($organization), member($organization)];
    $project = project($admin, $ana, $leo);
    $this->actingAs($admin);
    $url = PROJECTS_URL."/{$project->id}";

    $this->post($url, projectForm($project, ['deputy' => $case === 'por otra persona' ? (string) $mar->id : '']))->assertSessionHasNoErrors();

    $team = $case === 'por otra persona' ? [$ana->id => 'leader', $leo->id => 'member', $mar->id => 'deputy'] : [$ana->id => 'leader', $leo->id => 'member'];
    expect(rolesOf($project))->toBe($team);

    // Para sacarlo del proyecto se desmarca después.
    $this->post($url, projectForm($project, ['members' => []]))->assertSessionHasNoErrors();
    unset($team[$leo->id]);
    expect(rolesOf($project))->toBe($team);
})->with(['por otra persona', 'sin poner a nadie']);

test('RF-01: el líder y el suplente se intercambian', function () {
    [$organization, $admin] = orgAdmin();
    [$ana, $leo] = [member($organization), member($organization)];
    $project = project($admin, $ana, $leo);

    $this->actingAs($admin)->post(PROJECTS_URL."/{$project->id}", projectForm($project, ['leader' => (string) $leo->id, 'deputy' => (string) $ana->id]))
        ->assertSessionHasNoErrors();

    expect(rolesOf($project))->toBe([$ana->id => 'deputy', $leo->id => 'leader']);
});

test('RF-01: el nombre y los roles se guardan juntos o no se guarda nada', function () {
    [$organization, $admin] = orgAdmin();
    [$ana, $leo, $mar] = [member($organization), member($organization), member($organization)];
    $project = project($admin, $ana, members: [$leo]);
    $this->actingAs($admin);
    $before = everythingWithProjects();
    $fail = true;
    DB::listen(function ($query) use (&$fail): void {
        // Cuando ya se ha escrito todo lo demás.
        if ($fail && str_starts_with($query->sql, 'insert into "model_has_roles"')) {
            throw new RuntimeException('Falla al dar un rol.');
        }
    });
    $form = projectForm($project, ['name' => 'Reservas', 'leader' => (string) $leo->id, 'members' => [(string) $mar->id]]);

    $this->post(PROJECTS_URL."/{$project->id}", $form)->assertServerError();
    expect(everythingWithProjects())->toBe($before);

    $fail = false;
    $this->post(PROJECTS_URL."/{$project->id}", $form)->assertRedirect(PROJECTS_URL);
    expect(rolesOf($project))->toBe([$ana->id => 'member', $leo->id => 'leader', $mar->id => 'member'])
        ->and($project->fresh()->name)->toBe('Reservas');
});

test('RF-01: guardar un equipo no toca los demás proyectos de sus personas', function () {
    [$organization, $admin] = orgAdmin();
    [$ana, $leo] = [member($organization), member($organization)];
    $app = project($admin, $ana, members: [$leo]);
    $web = project($admin, $leo, $ana, name: 'Web de ayuda');

    $this->actingAs($admin)->post(PROJECTS_URL."/{$app->id}", projectForm($app, ['members' => []]))->assertSessionHasNoErrors();

    expect(rolesOf($app))->toBe([$ana->id => 'leader'])
        ->and(rolesOf($web))->toBe([$ana->id => 'deputy', $leo->id => 'leader']);
});

test('RF-01: quien sale de un proyecto deja de verlo al momento', function () {
    [$organization, $admin] = orgAdmin();
    $leo = member($organization);
    $project = project($admin, member($organization), members: [$leo]);
    asPerson($this, $leo)->get("/proyectos/{$project->id}")->assertOk();
    expect(ownProjects($this, $leo))->toBe(['App de reservas' => 'Miembro']);

    asPerson($this, $admin)->post(PROJECTS_URL."/{$project->id}", projectForm($project, ['members' => []]))->assertRedirect(PROJECTS_URL);

    asPerson($this, $leo)->get("/proyectos/{$project->id}")->assertForbidden()->assertDontSee('App de reservas');
    expect(ownProjects($this, $leo))->toBe([])
        ->and(permissionsIn($leo, $project))->toBe([]);
});

test('RF-02: a nadie se le dan dos roles desde el formulario', function (array $change, string $field) {
    [$organization, $admin] = orgAdmin();
    [$ana, $leo] = [member($organization), member($organization)];
    $project = project($admin, $admin);
    $this->actingAs($admin);
    $before = everythingWithProjects();
    $ids = ['ana' => (string) $ana->id, 'leo' => (string) $leo->id];
    $data = array_map(fn (string|array $value): string|array => is_array($value) ? array_map(fn (string $key): string => $ids[$key], $value) : $ids[$value], $change);

    $this->post(PROJECTS_URL, ['name' => 'Web de ayuda', ...$data])->assertSessionHasErrors([$field], null, 'project');
    $this->post(PROJECTS_URL."/{$project->id}", projectForm($project, $data))->assertSessionHasErrors([$field], null, 'project');

    expect(everythingWithProjects())->toBe($before);
})->with([
    'líder y suplente' => [['leader' => 'ana', 'deputy' => 'ana'], 'deputy'],
    'líder y miembro' => [['leader' => 'ana', 'members' => ['ana', 'leo']], 'members'],
    'suplente y miembro' => [['leader' => 'ana', 'deputy' => 'leo', 'members' => ['leo']], 'members'],
]);

test('RF-01: un formulario antiguo no quita a quien se acaba de añadir', function () {
    [$organization, $admin] = orgAdmin();
    [$ana, $leo, $mar, $paz] = array_map(fn (string $name): Person => member($organization, ['name' => $name]), ['Ana', 'Leo', 'Mar', 'Paz']);
    $project = project($admin, $ana, members: [$leo]);
    $this->actingAs($admin);
    $url = PROJECTS_URL."/{$project->id}";
    $form = projectForm($project, ['name' => 'Reservas', 'deputy' => (string) $paz->id, 'members' => []]);

    // Mar entra mientras el formulario está abierto.
    asPerson($this, $ana)->post("/proyectos/{$project->id}/miembros", ['person' => (string) $mar->id])->assertSessionHasNoErrors();
    asPerson($this, $admin);
    $before = everythingWithProjects();

    $page = $this->post($url, $form)->assertConflict()->assertSee('Otra persona ha cambiado este proyecto mientras lo hacías');

    expect(everythingWithProjects())->toBe($before);
    // Sus cambios siguen ahí, sobre el equipo de ahora: Mar está marcada y Leo no.
    expect(filledForm($page))->toBe(['name' => 'Reservas', 'leader' => (string) $ana->id, 'deputy' => (string) $paz->id, 'members' => [(string) $mar->id]])
        ->and(filledForm($page, 'current'))->toBe(['name' => 'App de reservas', 'leader' => (string) $ana->id, 'deputy' => '', 'members' => [(string) $leo->id, (string) $mar->id]]);
    $page->assertSeeInOrder(['Así está ahora', 'App de reservas', 'Ana', 'Leo', 'Mar']);

    // Al revisarlo y volver a guardar, ya se aplica.
    $this->post($url, ['name' => 'Reservas', 'leader' => (string) $ana->id, 'deputy' => (string) $paz->id, 'members' => [(string) $mar->id],
        'current_name' => 'App de reservas', 'current_leader' => (string) $ana->id, 'current_deputy' => '', 'current_members' => "{$leo->id},{$mar->id}",
    ])->assertRedirect(PROJECTS_URL);
    expect(rolesOf($project))->toBe([$ana->id => 'leader', $mar->id => 'member', $paz->id => 'deputy'])
        ->and($project->fresh()->name)->toBe('Reservas');
});

test('RF-01: un formulario antiguo no pisa otro cambio del proyecto', function (string $change) {
    [$organization, $admin] = orgAdmin();
    [$ana, $leo, $mar] = [member($organization), member($organization), member($organization)];
    $project = project($admin, $ana, $leo, [$mar]);
    $this->actingAs($admin);
    $url = PROJECTS_URL."/{$project->id}";
    $form = projectForm($project, ['members' => []]);
    $this->post($url, projectForm($project, match ($change) {
        'el nombre' => ['name' => 'Reservas'],
        'el líder' => ['leader' => (string) $mar->id],
        'el suplente' => ['deputy' => (string) $mar->id],
    }))->assertRedirect(PROJECTS_URL);
    $before = everythingWithProjects();

    $this->post($url, $form)->assertConflict();

    expect(everythingWithProjects())->toBe($before);
})->with(['el nombre', 'el líder', 'el suplente']);

test('RF-01: con el proyecto cambiado, quien se ha desactivado ya no sale en el formulario', function () {
    [$organization, $admin] = orgAdmin();
    [$ana, $leo] = [member($organization), member($organization)];
    $project = project($admin, $ana, members: [$leo]);
    $this->actingAs($admin);
    $form = projectForm($project, ['leader' => (string) $leo->id]);
    $this->post("/personas/{$leo->id}/desactivar")->assertSessionHasNoErrors();

    $page = $this->post(PROJECTS_URL."/{$project->id}", $form)->assertConflict();

    // Era el líder elegido: se vuelve a proponer el que hay.
    expect(filledForm($page)['leader'])->toBe((string) $ana->id)
        ->and(rolesOf($project))->toBe([$ana->id => 'leader']);
});

test('RF-01: con el proyecto cambiado, nadie sale a la vez de líder y de suplente', function (string $case) {
    [$organization, $admin] = orgAdmin();
    [$ana, $leo, $mar, $paz] = [member($organization), member($organization), member($organization), member($organization)];
    $project = project($admin, $ana, $mar, [$leo, $paz]);
    $this->actingAs($admin);
    $url = PROJECTS_URL."/{$project->id}";
    [$mine, $theirs, $leader, $deputy] = match ($case) {
        'elijo de suplente a quien ya lidera' => [['deputy' => $leo], ['leader' => $leo], $leo, $mar],
        'elijo de líder a quien ya suple' => [['leader' => $leo], ['deputy' => $leo], $leo, null],
        'elijo de líder a quien se ha desactivado, y de suplente a quien lidera' => [['leader' => $paz, 'deputy' => $ana], [], $ana, $mar],
    };
    $ids = fn (array $people): array => array_map(fn (Person $person): string => (string) $person->id, $people);
    $form = projectForm($project, $ids($mine));
    $theirs === []
        ? $this->post("/personas/{$paz->id}/desactivar")->assertSessionHasNoErrors()
        : $this->post($url, projectForm($project, $ids($theirs)))->assertRedirect(PROJECTS_URL);

    $page = $this->post($url, $form)->assertConflict();
    $filled = filledForm($page);

    expect($filled['leader'])->toBe((string) $leader->id)
        ->and($filled['deputy'])->toBe($deputy === null ? null : (string) $deputy->id);

    // Lo que propone se puede guardar tal cual.
    $this->post($url, [...$filled, 'deputy' => $filled['deputy'] ?? '', ...asSeen(filledForm($page, 'current'))])
        ->assertSessionHasNoErrors()->assertRedirect(PROJECTS_URL);
    expect(array_search('leader', rolesOf($project), true))->toBe($leader->id);
})->with([
    'elijo de suplente a quien ya lidera',
    'elijo de líder a quien ya suple',
    'elijo de líder a quien se ha desactivado, y de suplente a quien lidera',
]);

// A partir de «max_input_vars» campos, PHP descarta el resto sin decir nada: la lista llegaría recortada.
test('RF-01: con más miembros de los que caben no se guarda nada, tampoco al crear', function () {
    [$organization, $admin] = orgAdmin();
    [$ana, $leo] = [member($organization), member($organization)];
    $project = project($admin, $ana, members: [$leo]);
    $url = PROJECTS_URL."/{$project->id}";
    $this->actingAs($admin);
    $before = everythingWithProjects();
    $many = array_map(strval(...), range(1_000_001, 1_000_000 + (int) ini_get('max_input_vars') - 19));

    foreach ([[$url, projectForm($project, ['members' => $many])], [PROJECTS_URL, newProject($ana, ['name' => 'Web', 'members' => $many])]] as [$to, $data]) {
        $this->post($to, $data)->assertRedirect($to);
        $page = $this->get($to)->assertSee('Son demasiados miembros: caben 980 como máximo. No se ha guardado nada.');
        // No se propone la lista recortada: volver a guardarla quitaría a quien falta.
        expect(filledForm($page)['members'])->toBe($to === $url ? [(string) $leo->id] : []);
    }

    expect(everythingWithProjects())->toBe($before);
});

test('RF-01: un proyecto tiene 980 miembros como máximo', function () {
    [$organization, $admin] = orgAdmin();
    [$ana, $leo] = [member($organization), member($organization)];
    $rows = Person::factory()->count(980)->make(['organization_id' => $organization->id, 'password' => 'x'])
        ->map(fn (Person $person): array => $person->getAttributes())->all();
    Person::query()->insert($rows);
    $members = Person::query()->whereNotIn('id', [$admin->id, $ana->id, $leo->id])->orderBy('id')->pluck('id')->map(strval(...))->all();
    $this->actingAs($admin)->post(PROJECTS_URL, newProject($ana, ['members' => $members]))->assertSessionHasNoErrors();
    $project = Project::query()->sole();
    $url = PROJECTS_URL."/{$project->id}";

    // Todo lo que envía el navegador cabe en lo que PHP admite.
    $sent = HTMLDocument::createFromString((string) $this->get($url)->getContent(), LIBXML_NOERROR)
        ->querySelectorAll('main form input:not([type=checkbox]), main form select, main form input[checked]');
    expect($sent->length)->toBeLessThanOrEqual((int) ini_get('max_input_vars'));
    $this->post($url, projectForm($project, ['name' => 'Reservas']))->assertRedirect(PROJECTS_URL)->assertSessionHasNoErrors();
    // Un miembro que pasa a liderar no cuenta, aunque siga marcado: queda sitio para quien lideraba.
    $this->post($url, projectForm($project, ['leader' => $members[0]]))->assertRedirect(PROJECTS_URL)->assertSessionHasNoErrors();
    expect(count(array_keys(rolesOf($project), 'member')))->toBe(980);

    // Pero elegir a alguien de fuera dejaría un miembro de más, y ya no se podría volver a cambiar.
    $before = rolesOf($project);
    $this->post($url, projectForm($project, ['leader' => (string) $leo->id]))->assertRedirect($url);
    $this->get($url)->assertSee('Son demasiados miembros');
    expect(rolesOf($project))->toBe($before);
});

test('RF-01: quien deja de suplir también cuenta para el tope de miembros', function () {
    [$organization, $admin] = orgAdmin();
    [$ana, $leo, $mar] = [member($organization), member($organization), member($organization)];
    $project = project($admin, $ana, $leo);
    $url = PROJECTS_URL."/{$project->id}";
    $full = array_map(strval(...), range(1_000_001, 1_000_000 + (int) ini_get('max_input_vars') - 20));
    $before = everythingWithProjects();

    $this->actingAs($admin)->post($url, projectForm($project, ['deputy' => (string) $mar->id, 'members' => $full]))->assertRedirect($url);

    $this->get($url)->assertSee('Son demasiados miembros');
    expect(everythingWithProjects())->toBe($before);
});

test('RF-01: con el proyecto cambiado, se juntan los cambios de las dos personas', function (string $case) {
    [$organization, $admin] = orgAdmin();
    [$ana, $leo, $mar, $paz] = [member($organization), member($organization), member($organization), member($organization)];
    $project = project($admin, $ana, members: [$leo]);
    $this->actingAs($admin);
    $url = PROJECTS_URL."/{$project->id}";
    $ids = fn (Person ...$people): array => array_map(fn (Person $person): string => (string) $person->id, $people);
    [$mine, $theirs, $expected] = match ($case) {
        'cada una marca a alguien' => [['members' => $ids($leo, $paz)], ['members' => $ids($leo, $mar)], ['members' => $ids($leo, $mar, $paz)]],
        'la otra cambia el nombre' => [['members' => $ids($leo, $paz)], ['name' => 'Reservas'], ['name' => 'Reservas', 'members' => $ids($leo, $paz)]],
        'marco a quien la otra pone de líder' => [['members' => $ids($leo, $paz)], ['leader' => (string) $paz->id], ['leader' => (string) $paz->id, 'members' => $ids($ana, $leo)]],
        'marco a quien la otra pone de suplente' => [['members' => $ids($leo, $paz)], ['deputy' => (string) $paz->id], ['deputy' => (string) $paz->id]],
    };
    $form = projectForm($project, $mine);
    $before = ['name' => 'App de reservas', 'leader' => (string) $ana->id, 'deputy' => null, 'members' => $ids($leo)];
    $this->post($url, projectForm($project, $theirs))->assertRedirect(PROJECTS_URL);

    $filled = filledForm($this->post($url, $form)->assertConflict());

    sort($filled['members']);
    expect($filled)->toBe([...$before, ...$expected]);
})->with(['cada una marca a alguien', 'la otra cambia el nombre', 'marco a quien la otra pone de líder', 'marco a quien la otra pone de suplente']);

test('RF-01: enviar dos veces el mismo cambio no es un conflicto', function (string $field) {
    [$organization, $admin] = orgAdmin();
    [$ana, $leo] = [member($organization), member($organization)];
    $project = project($admin, $ana);
    $url = PROJECTS_URL."/{$project->id}";
    $form = projectForm($project, ['name' => ['name' => 'Reservas'], 'leader' => ['leader' => (string) $leo->id]][$field]);
    $this->actingAs($admin)->post($url, $form)->assertRedirect(PROJECTS_URL);
    $saved = [$project->fresh()->name, rolesOf($project)];

    $this->post($url, $form)->assertRedirect(PROJECTS_URL)->assertSessionHasNoErrors();

    expect([$project->fresh()->name, rolesOf($project)])->toBe($saved);
})->with(['name', 'leader']);

test('RF-01: el foco va al primer campo con error', function (array $wrong, string $focused) {
    [$organization, $admin] = orgAdmin();
    $ana = member($organization);
    $data = newProject($ana, $wrong === ['members'] ? ['members' => [(string) $ana->id]] : array_fill_keys($wrong, ''));
    $data = in_array('deputy', $wrong, true) ? [...$data, 'deputy' => (string) $ana->id] : $data;
    $this->actingAs($admin)->post(PROJECTS_URL, $data)->assertRedirect(PROJECTS_URL);

    $marked = HTMLDocument::createFromString((string) $this->get(PROJECTS_URL)->getContent(), LIBXML_NOERROR)->querySelectorAll('[autofocus]');

    expect(array_map(fn (Element $element): string => $element->getAttribute('name'), iterator_to_array($marked, false)))->toBe([$focused]);
})->with([
    'nombre' => [['name'], 'name'],
    'nombre y líder' => [['name', 'leader'], 'name'],
    'líder' => [['leader'], 'leader'],
    'suplente' => [['deputy'], 'deputy'],
    'miembros' => [['members'], 'members[]'],
]);

test('RF-01: tras un error se sigue comparando con lo que se veía', function () {
    [$organization, $admin] = orgAdmin();
    [$ana, $leo] = [member($organization), member($organization)];
    $project = project($admin, $ana);
    $url = PROJECTS_URL."/{$project->id}";
    $this->actingAs($admin)->post($url, projectForm($project, ['name' => '']))->assertRedirect($url);
    app(ProjectTeam::class)->give($project, $leo, ProjectRole::Member);

    expect(filledForm($this->get($url), 'current'))->toBe(['name' => 'App de reservas', 'leader' => (string) $ana->id, 'deputy' => '', 'members' => []]);
});

test('RF-01: tras un error se siguen enviando los miembros que se veían', function () {
    [$organization, $admin] = orgAdmin();
    [$ana, $leo] = [member($organization), member($organization)];
    $project = project($admin, $ana, members: [$leo]);
    $url = PROJECTS_URL."/{$project->id}";

    $this->actingAs($admin)->post($url, projectForm($project, ['name' => '', 'members' => []]))->assertRedirect($url);

    expect(filledForm($this->get($url), 'current')['members'])->toBe([(string) $leo->id]);
});

test('RF-01: un proyecto no admite personas de otra organización, tampoco desde el formulario', function (string $field) {
    [$organization, $admin] = orgAdmin();
    [$other] = orgAdmin('Tienda Sur');
    $outsider = member($other, ['name' => 'Nadie de aquí']);
    $project = project($admin, $admin);
    $this->actingAs($admin);
    $before = everythingWithProjects();
    $change = [$field => $field === 'members' ? [(string) $outsider->id] : (string) $outsider->id];

    $this->post(PROJECTS_URL, newProject($admin, ['name' => 'Web de ayuda', ...$change]))->assertNotFound();
    $this->post(PROJECTS_URL."/{$project->id}", projectForm($project, $change))->assertNotFound();

    expect(everythingWithProjects())->toBe($before);
    $page = $this->get(PROJECTS_URL)->assertDontSee('Nadie de aquí');
    expect(choices($page, $field))->not->toContain((string) $outsider->id);
})->with(['leader', 'deputy', 'members']);

test('CA-47: el proyecto de otra organización no existe para quien administra la suya', function () {
    [$organization, $admin] = orgAdmin();
    [, $otherAdmin] = orgAdmin('Tienda Sur');
    $foreign = project($otherAdmin, $otherAdmin, name: 'Secreto del sur');
    $this->actingAs($admin);
    $before = everythingWithProjects();
    $url = PROJECTS_URL."/{$foreign->id}";

    $this->get($url)->assertNotFound();
    // También con datos que no valen: no se dice que existe.
    $this->post($url, projectForm($foreign, ['name' => 'Mío']))->assertNotFound();
    $this->post($url, [])->assertNotFound();
    $this->get(PROJECTS_URL.'/999999999999999999')->assertNotFound();
    $this->get(PROJECTS_URL)->assertOk()->assertDontSee('Secreto del sur');

    expect(everythingWithProjects())->toBe($before);
});

// Pedir lo ajeno por su identificador no basta: una lista sin filtro lo enseñaría sin que nadie lo pida.
test('CA-47: ninguna pantalla de proyectos enseña nada de otra organización', function (string $screen) {
    [$organization, $admin] = orgAdmin(admin: ['name' => 'Ada']);
    [$ana, $leo] = [member($organization, ['name' => 'Ana']), member($organization, ['name' => 'Leo'])];
    $legal = area($organization, 'Legal', $ana);
    $project = project($admin, $ana, $leo);
    [$south, $southAdmin] = orgAdmin('Tienda Sur', ['name' => 'Úrsula']);
    [$nico, $olga] = [member($south, ['name' => 'Nico']), member($south, ['name' => 'Olga'], activated: false)];
    area($south, 'Producto', $nico);
    project($southAdmin, $nico, $olga, [$southAdmin], 'Secreto del sur');
    $this->actingAs($admin);
    $url = PROJECTS_URL."/{$project->id}";

    $page = match ($screen) {
        'la lista' => $this->get(PROJECTS_URL),
        'el proyecto' => $this->get($url),
        'el proyecto tras un error' => $this->followingRedirects()->from($url)->post($url, projectForm($project, ['name' => ''])),
        'el proyecto que cambió otra persona' => $this->post($url, projectForm($project, ['name' => 'Reservas', 'current_name' => 'Otro'])),
        'la ficha de quien lidera' => $this->get("/personas/{$ana->id}"),
        'mis proyectos' => asPerson($this, $ana)->get('/proyectos'),
        'la página del proyecto' => asPerson($this, $ana)->get("/proyectos/{$project->id}"),
        'la página del proyecto tras un error' => asPerson($this, $ana)->followingRedirects()->post("/proyectos/{$project->id}/miembros"),
    };

    $page->assertSee('App de reservas');
    foreach (['Tienda Sur', 'Úrsula', 'Nico', 'Olga', 'Producto', 'Secreto del sur'] as $foreign) {
        $page->assertDontSee($foreign);
    }

    // Y lo que se puede elegir es justo lo propio.
    if ($screen === 'la ficha de quien lidera') {
        $areas = HTMLDocument::createFromString((string) $page->getContent(), LIBXML_NOERROR)->querySelectorAll('input[name="areas[]"]');
        expect(array_map(fn (Element $area): string => $area->getAttribute('value'), iterator_to_array($areas, false)))->toBe([(string) $legal->id]);
    } elseif (in_array($screen, ['la lista', 'el proyecto', 'el proyecto tras un error', 'el proyecto que cambió otra persona'], true)) {
        foreach (['leader', 'deputy', 'members'] as $field) {
            expect(choices($page, $field))->toBe([(string) $admin->id, (string) $ana->id, (string) $leo->id]);
        }
    } elseif ($screen !== 'mis proyectos') {
        // De las propias, la única que no está en el proyecto.
        expect(choices($page, 'person'))->toBe([(string) $admin->id]);
    }
})->with([
    'la lista', 'el proyecto', 'el proyecto tras un error', 'el proyecto que cambió otra persona', 'la ficha de quien lidera',
    'mis proyectos', 'la página del proyecto', 'la página del proyecto tras un error',
]);

// Sin las pantallas delante: el caso de uso no se fía de que ya se haya mirado.
test('RF-01: cambiar un proyecto comprueba por sí mismo quién lo pide', function (string $who, string $refusal) {
    [$organization, $admin] = orgAdmin();
    [, $otherAdmin] = orgAdmin('Tienda Sur');
    $leader = member($organization);
    $project = project($admin, $leader);
    $actor = match ($who) {
        'el líder' => $leader, 'quien administra HoldBy' => holdByAdmin(), 'otra organización' => $otherAdmin,
    };
    $before = everythingWithProjects();
    // Con su propia gente: lo único ajeno es el proyecto.
    $lead = $who === 'otra organización' ? $otherAdmin->id : $leader->id;

    expect(fn () => app(UpdateProject::class)->handle($actor, $project->id, $project->name, new Team($lead, null, []), 'Otro', $lead, null, []))
        ->toThrow($refusal)
        ->and(everythingWithProjects())->toBe($before);
})->with([
    'el líder' => ['el líder', AuthorizationException::class],
    'quien administra HoldBy' => ['quien administra HoldBy', AuthorizationException::class],
    'otra organización' => ['otra organización', ModelNotFoundException::class],
]);

test('RF-01: solo el administrador crea y cambia proyectos, también por las pantallas', function (string $who) {
    [$organization, $admin] = orgAdmin();
    [$leader, $deputy, $member] = [member($organization), member($organization), member($organization)];
    $project = project($admin, $leader, $deputy, [$member]);
    $actor = match ($who) {
        'el líder' => $leader, 'el suplente' => $deputy, 'un miembro' => $member, 'quien administra HoldBy' => holdByAdmin(),
    };
    $this->actingAs($actor);
    $before = everythingWithProjects();
    $url = PROJECTS_URL."/{$project->id}";

    $this->get(PROJECTS_URL)->assertForbidden();
    $this->get($url)->assertForbidden();
    $this->post(PROJECTS_URL, newProject($leader, ['name' => 'Web de ayuda']))->assertForbidden();
    $this->post($url, projectForm($project, ['name' => 'Otro']))->assertForbidden();
    $this->post($url, projectForm($project, ['leader' => (string) $member->id]))->assertForbidden();
    $this->post($url, projectForm($project, ['members' => []]))->assertForbidden();

    expect(everythingWithProjects())->toBe($before);
})->with(['el líder', 'el suplente', 'un miembro', 'quien administra HoldBy']);

test('RF-01: quien deja de administrar a la vez no guarda el proyecto', function (string $action) {
    [$organization, $admin] = orgAdmin();
    member($organization, admin: true);
    $project = project($admin, $admin);
    $form = projectForm($project, ['name' => 'Otro']);
    $this->actingAs($admin);
    // La sesión sigue diciendo que administra; la base de datos ya no.
    DB::table('people')->where('id', $admin->id)->update(['is_organization_admin' => false]);
    $before = everythingWithProjects();

    ($action === 'crear' ? $this->post(PROJECTS_URL, newProject($admin, ['name' => 'Otro'])) : $this->post(PROJECTS_URL."/{$project->id}", $form))
        ->assertForbidden();

    expect(everythingWithProjects())->toBe($before);
})->with(['crear', 'cambiar']);

test('RF-01: lo que no se puede leer se rechaza sin romper la página', function (array $data, string $field) {
    [$organization, $admin] = orgAdmin();
    $project = project($admin, $admin);
    $this->actingAs($admin);
    $before = everythingWithProjects();
    $url = PROJECTS_URL."/{$project->id}";

    $this->post($url, projectForm($project, $data))->assertRedirect($url)->assertSessionHasErrors([$field], null, 'project');
    $this->get($url)->assertOk();
    if (! str_starts_with(array_key_first($data), 'current_')) {
        $this->post(PROJECTS_URL, newProject($admin, ['name' => 'Web', ...$data]))->assertRedirect(PROJECTS_URL)->assertSessionHasErrors([$field], null, 'project');
        $this->get(PROJECTS_URL)->assertOk();
    }

    expect(everythingWithProjects())->toBe($before);
})->with([
    'líder con letras' => [['leader' => 'abc'], 'leader'],
    'líder en una lista' => [['leader' => ['1']], 'leader'],
    'líder con más cifras de las que caben' => [['leader' => str_repeat('9', 19)], 'leader'],
    'suplente con letras' => [['deputy' => '-1'], 'deputy'],
    'suplente en una lista' => [['deputy' => ['1']], 'deputy'],
    'miembros en un texto' => [['members' => '1'], 'members'],
    'miembros con letras' => [['members' => ['x']], 'members'],
    'miembros dentro de otra lista' => [['members' => [['1']]], 'members'],
    'nombre anterior en una lista' => [['current_name' => ['x']], 'name'],
    'líder anterior vacío' => [['current_leader' => ''], 'name'],
    'miembros anteriores que no son números' => [['current_members' => '7,x'], 'name'],
    'miembros anteriores en una lista' => [['current_members' => ['7']], 'name'],
    'equipo anterior imposible' => [['current_members' => '7', 'current_deputy' => '7'], 'name'],
]);

test('CA-144: quien lidera un proyecto no se desactiva sin elegir a otra persona', function () {
    [$organization, $admin] = orgAdmin();
    [$ana, $leo] = [member($organization, ['name' => 'Ana']), member($organization, ['name' => 'Leo'])];
    $app = project($admin, $ana, members: [$leo]);
    $web = project($admin, $leo, members: [$ana], name: 'Web de ayuda');
    area($organization, 'Legal', $ana);
    linkFor($ana, $admin);
    $this->actingAs($admin);
    $before = everythingWithProjects();
    $url = "/personas/{$ana->id}";

    $this->post("{$url}/desactivar")->assertRedirect($url);

    expect(everythingWithProjects())->toBe($before);
    $this->get($url)->assertSee('Lidera «App de reservas». Elige antes a otra persona para liderarlo.')
        ->assertSee('href="'.route('projects.manage.show', $app->id).'"', false)
        ->assertDontSee('Web de ayuda');

    $this->post(PROJECTS_URL."/{$app->id}", projectForm($app, ['leader' => (string) $leo->id]))->assertSessionHasNoErrors();
    expect(rolesOf($app))->toBe([$ana->id => 'member', $leo->id => 'leader']);
    $this->get($url)->assertSee('Sí, desactivar la cuenta');
    $this->post("{$url}/desactivar")->assertRedirect($url)->assertSessionHasNoErrors();

    expect($ana->fresh()->deactivated_at)->not->toBeNull()
        ->and(rolesOf($app))->toBe([$leo->id => 'leader'])
        ->and(rolesOf($web))->toBe([$leo->id => 'leader'])
        ->and(permissionsIn($ana->fresh(), $app))->toBe([]);

    // No se la puede elegir: ni sale en los formularios ni se admite a mano.
    $page = $this->get(PROJECTS_URL);
    foreach (['leader', 'deputy', 'members'] as $field) {
        expect(choices($page, $field))->toBe([(string) $leo->id, (string) $admin->id]);
        $value = $field === 'members' ? [(string) $ana->id] : (string) $ana->id;
        $this->post(PROJECTS_URL, newProject($leo, ['name' => 'Otro', $field => $value]))->assertSessionHasErrors([$field], null, 'project');
        $this->post(PROJECTS_URL."/{$app->id}", projectForm($app, [$field => $value]))->assertSessionHasErrors([$field], null, 'project');
    }
    expect(rolesOf($app))->toBe([$leo->id => 'leader'])->and(Project::query()->count())->toBe(2);
});

test('CA-144: se dicen todos los proyectos que necesitan otro líder', function () {
    [$organization, $admin] = orgAdmin();
    $ana = member($organization);
    project($admin, $ana, name: 'Web de ayuda');
    project($admin, $ana);

    $this->actingAs($admin)->post("/personas/{$ana->id}/desactivar")
        ->assertSessionHasErrors(['account' => 'Lidera «App de reservas» y «Web de ayuda». Elige antes a otra persona para liderar cada uno.'], null, 'account');
    expect($ana->fresh()->deactivated_at)->toBeNull();
});

test('RF-46: al volver a activar una cuenta empieza sin proyectos', function () {
    [$organization, $admin] = orgAdmin();
    $ana = member($organization);
    $project = project($admin, $admin, members: [$ana]);
    $this->actingAs($admin)->post("/personas/{$ana->id}/desactivar");
    $this->post("/personas/{$ana->id}/activar")->assertOk();

    expect(rolesOf($project))->toBe([$admin->id => 'leader'])
        ->and(choices($this->get(PROJECTS_URL), 'members'))->toContain((string) $ana->id);
});

test('CA-32: añadir es lo único que el líder cambia del equipo', function (string $who) {
    [$organization, $admin] = orgAdmin();
    [$leader, $deputy, $member] = [member($organization), member($organization), member($organization)];
    $project = project($admin, $leader, $deputy, [$member]);
    $other = project($admin, $member, members: [$leader, $deputy], name: 'Web de ayuda');
    $outside = project($admin, $member, name: 'Otro');
    $new = member($organization);
    $this->actingAs($who === 'el líder' ? $leader : $deputy);
    $before = everythingWithProjects();
    $url = PROJECTS_URL."/{$project->id}";

    // Quitar a alguien, dar otro rol, crear una persona y añadir a un proyecto que no lidera ni suple.
    $this->post($url, projectForm($project, ['members' => []]))->assertForbidden();
    $this->post($url, projectForm($project, ['deputy' => (string) $member->id]))->assertForbidden();
    $this->post('/personas', ['name' => 'Nueva', 'email' => 'nueva@tienda.example'])->assertForbidden();
    $this->post("/personas/{$member->id}/desactivar")->assertForbidden();
    $this->post("/proyectos/{$other->id}/miembros", ['person' => (string) $new->id])->assertForbidden();
    $this->post("/proyectos/{$outside->id}/miembros", ['person' => (string) $new->id])->assertForbidden();
    expect(everythingWithProjects())->toBe($before);

    // Al añadir, un rol escrito a mano no cuenta: entra como miembro.
    $this->post("/proyectos/{$project->id}/miembros", ['person' => (string) $new->id, 'role' => 'deputy'])->assertSessionHasNoErrors();
    expect(rolesOf($project)[$new->id])->toBe('member');
})->with(['el líder', 'el suplente']);

test('RF-01: dos personas que se llaman igual se distinguen por su correo', function () {
    [$organization, $admin] = orgAdmin();
    member($organization, ['name' => 'Ana', 'email' => 'ana1@tienda.example']);
    member($organization, ['name' => 'Ana', 'email' => 'ana2@tienda.example']);
    member($organization, ['name' => 'Leo', 'email' => 'leo@tienda.example']);

    $this->actingAs($admin)->get(PROJECTS_URL)
        ->assertSee('Ana, ana1@tienda.example')->assertSee('Ana, ana2@tienda.example')->assertDontSee('leo@tienda.example');
});

test('RF-01: la lista de proyectos no hace una consulta por cada uno', function () {
    [$organization, $admin] = orgAdmin();
    $count = function () use ($admin): int {
        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->actingAs($admin)->get(PROJECTS_URL)->assertOk();

        return count(DB::getQueryLog());
    };
    project($admin, $admin, name: 'Uno');
    $one = $count();
    foreach (['Dos', 'Tres', 'Cuatro'] as $name) {
        project($admin, member($organization), members: [member($organization)], name: $name);
    }

    expect($count())->toBe($one);
});

test('RF-01: el menú de quien administra lleva a los proyectos', function () {
    [$organization, $admin] = orgAdmin();
    $link = 'href="'.route('projects.manage').'"';

    $this->actingAs($admin)->get('/areas')->assertSee($link, false);
    asPerson($this, member($organization))->get('/proyectos')->assertOk()->assertDontSee($link, false);
});
