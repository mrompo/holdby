<?php

// Cada persona ve sus proyectos y el equipo de cada uno (RF-34, RNF-02).

use App\Domain\Projects\ProjectPermission;
use App\Domain\Projects\ProjectRole;
use App\Infrastructure\Access\Person;
use Dom\Element;
use Dom\HTMLDocument;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

require_once __DIR__.'/../SignsIn.php';
require_once __DIR__.'/../Projects.php';
require_once __DIR__.'/../Blockers.php';

beforeEach(function () {
    $this->travelTo('2026-12-31 10:00:00 UTC');
});

test('CA-42: con varios proyectos se elige y se ve el rol en cada uno', function () {
    [$organization, $admin] = orgAdmin();
    [$ana, $leo] = [member($organization, ['email' => 'ana@tienda.example']), member($organization)];
    $web = project($admin, $leo, members: [$ana], name: 'Web de ayuda');
    $app = project($admin, $ana);
    project($admin, $leo, name: 'Sin Ana');

    signIn($this, ['email' => 'ana@tienda.example'])->assertRedirect('/proyectos');

    $this->get('/proyectos')->assertOk()->assertSee('<title>Mis proyectos · HoldBy</title>', false)
        ->assertSee('href="'.route('projects.show', $app->id).'"', false)
        ->assertSee('href="'.route('projects.show', $web->id).'"', false)
        ->assertDontSee('Sin Ana')->assertDontSee('Todavía no estás');
    expect(ownProjects($this, $ana))->toBe(['App de reservas' => 'Líder', 'Web de ayuda' => 'Miembro']);
});

test('CA-43: con un solo proyecto se llega directamente', function () {
    [$organization, $admin] = orgAdmin();
    $ana = member($organization, ['email' => 'ana@tienda.example']);
    $project = project($admin, $admin, $ana);

    signIn($this, ['email' => 'ana@tienda.example'])->assertRedirect("/proyectos/{$project->id}");

    $this->get("/proyectos/{$project->id}")->assertOk()
        ->assertSee('<title>App de reservas · HoldBy</title>', false)->assertSee('Tu rol: Suplente');
    // Quien ya ha entrado y vuelve a la entrada llega al mismo sitio, y la lista se puede abrir igual.
    $this->get('/entrar')->assertRedirect("/proyectos/{$project->id}");
    $this->get('/proyectos')->assertOk()->assertSee('App de reservas');
});

test('CA-43: con un solo proyecto, si había pedido otra página, se llega a esa', function () {
    [$organization, $admin] = orgAdmin();
    project($admin, member($organization, ['email' => 'ana@tienda.example']));
    $this->get('/proyectos')->assertRedirect('/entrar');

    signIn($this, ['email' => 'ana@tienda.example'])->assertRedirect('/proyectos');
});

test('CA-44: sin proyectos se explica qué ocurre', function () {
    [$organization, $admin] = orgAdmin();
    member($organization, ['email' => 'ana@tienda.example']);
    // Que la organización tenga proyectos no cambia nada: no son suyos.
    project($admin, $admin);

    signIn($this, ['email' => 'ana@tienda.example'])->assertRedirect('/proyectos');

    $this->get('/proyectos')->assertOk()
        ->assertSee('Todavía no estás en ningún proyecto. Pídele a quien administra tu organización que te añada.')
        ->assertDontSee('App de reservas');
});

test('CA-70: el administrador llega como los demás, con «Configuración» en el menú', function () {
    [$organization, $one] = orgAdmin(admin: ['email' => 'una@tienda.example']);
    member($organization, ['email' => 'ninguno@tienda.example'], admin: true);
    member($organization, ['email' => 'ana@tienda.example']);
    $project = project($one, $one);
    // El menú se enseña dos veces: al lado en el ordenador y abajo en el móvil.
    $arrive = function (string $email): array {
        $landing = (string) signIn($this, ['email' => $email])->headers->get('Location');
        $page = HTMLDocument::createFromString((string) $this->get($landing)->assertOk()->getContent(), LIBXML_NOERROR);
        $count = fn (string $selector): int => $page->querySelectorAll($selector.' a[href="'.route('settings').'"]')->length;
        $this->post('/salir');

        return [$landing, $count('.hb-sidenav'), $count('.hb-tabbar'), $count('main'), str_contains((string) $page->body?->textContent, 'Configuración')];
    };

    expect($arrive('una@tienda.example'))->toBe([route('projects.show', $project->id), 1, 1, 0, true])
        ->and($arrive('ninguno@tienda.example'))->toBe([route('projects'), 1, 1, 1, true])
        ->and($arrive('ana@tienda.example'))->toBe([route('projects'), 0, 0, 0, false]);
});

test('CA-70: «Configuración» reúne lo que se administra, y solo la abre quien administra', function () {
    [$organization, $admin] = orgAdmin();
    $leader = member($organization);
    project($admin, $leader);

    $page = $this->actingAs($admin)->get('/configuracion')->assertOk()->assertSee('<title>Configuración · HoldBy</title>', false);
    $links = HTMLDocument::createFromString((string) $page->getContent(), LIBXML_NOERROR)->querySelectorAll('main h2 a');
    expect(array_map(fn (Element $link): string => $link->getAttribute('href'), iterator_to_array($links, false)))
        ->toBe([route('projects.manage'), route('areas'), route('people')]);

    asPerson($this, $leader)->get('/configuracion')->assertForbidden();
    asPerson($this, holdByAdmin())->get('/configuracion')->assertForbidden();
});

test('CA-70: el menú dice qué cuelga de «Configuración»', function () {
    [, $admin] = orgAdmin();

    $page = HTMLDocument::createFromString((string) $this->actingAs($admin)->get('/proyectos')->assertOk()->getContent(), LIBXML_NOERROR);
    $links = $page->querySelectorAll('.hb-sidenav [role=group][aria-label="Configuración"] a');

    expect(array_map(fn (Element $link): string => trim((string) $link->textContent), iterator_to_array($links, false)))
        ->toBe(['Proyectos', 'Áreas', 'Personas']);
});

test('CA-70: el menú señala dónde se está', function (string $uri, string $side, string $tab) {
    [, $admin] = orgAdmin();
    $project = project($admin, $admin);
    $feature = feature($project);
    $uri = strtr($uri, ['{project}' => $project->id, '{person}' => $admin->id, '{feature}' => $feature->id, '{blocker}' => blocker($admin, $feature)->id]);

    $page = HTMLDocument::createFromString((string) $this->actingAs($admin)->get($uri)->assertOk()->getContent(), LIBXML_NOERROR);
    $current = fn (string $menu): array => array_map(
        fn (Element $link): string => trim((string) $link->textContent),
        iterator_to_array($page->querySelectorAll("{$menu} a[aria-current]"), false),
    );

    expect([$current('.hb-sidenav'), $current('.hb-tabbar')])->toBe([[$side], [$tab]]);
})->with([
    ['/proyectos', 'Mis proyectos', 'Mis proyectos'],
    ['/proyectos/{project}', 'Mis proyectos', 'Mis proyectos'],
    ['/proyectos/{project}/features/nueva', 'Mis proyectos', 'Mis proyectos'],
    ['/features/{feature}', 'Mis proyectos', 'Mis proyectos'],
    ['/proyectos/{project}/bloqueos/nuevo', 'Mis proyectos', 'Mis proyectos'],
    ['/bloqueos/{blocker}', 'Mis proyectos', 'Mis proyectos'],
    ['/bloqueos/{blocker}/corregir', 'Mis proyectos', 'Mis proyectos'],
    ['/configuracion', 'Configuración', 'Configuración'],
    ['/configuracion/proyectos', 'Proyectos', 'Configuración'],
    ['/configuracion/proyectos/{project}', 'Proyectos', 'Configuración'],
    ['/areas', 'Áreas', 'Configuración'],
    ['/personas', 'Personas', 'Configuración'],
    ['/personas/{person}', 'Personas', 'Configuración'],
]);

test('CA-70: el menú señala «Mis proyectos» también si no se ha podido añadir a alguien', function () {
    [, $admin] = orgAdmin();
    $project = project($admin, $admin);

    $response = $this->actingAs($admin)->post("/proyectos/{$project->id}/miembros", ['person' => (string) $admin->id])->assertConflict();
    $page = HTMLDocument::createFromString((string) $response->getContent(), LIBXML_NOERROR);

    foreach (['.hb-sidenav', '.hb-tabbar'] as $menu) {
        $current = iterator_to_array($page->querySelectorAll("{$menu} a[aria-current=page]"), false);
        expect(array_map(fn (Element $link): string => trim((string) $link->textContent), $current))->toBe(['Mis proyectos']);
    }
});

test('CA-71: el equipo de un proyecto se ve desde dentro', function () {
    [$organization, $admin] = orgAdmin();
    [$ana, $leo, $mar, $paz] = array_map(
        fn (string $name): Person => member($organization, ['name' => $name, 'email' => strtolower($name).'@tienda.example'], activated: $name !== 'Paz'),
        ['Ana', 'Leo', 'Mar', 'Paz'],
    );
    $project = project($admin, $ana, $leo, [$mar, $paz]);

    $page = $this->actingAs($mar)->get("/proyectos/{$project->id}")->assertOk()->assertSee('Tu rol: Miembro');

    $team = HTMLDocument::createFromString((string) $page->getContent(), LIBXML_NOERROR)->querySelector('main .page-team');
    expect(trim((string) preg_replace('/\s+/', ' ', (string) $team?->textContent)))->toBe('Lo lidera Ana Lo suple Leo Miembros Mar Paz');
    foreach (['ana', 'leo', 'mar', 'paz'] as $name) {
        $page->assertDontSee("{$name}@tienda.example");
    }
    // Quién no ha activado su cuenta solo lo ve quien administra.
    $page->assertDontSee('Sin activar');
});

test('CA-47: un proyecto de otra organización no existe', function () {
    [, $admin] = orgAdmin();
    [, $southAdmin] = orgAdmin('Tienda Sur');
    $foreign = project($southAdmin, $southAdmin, name: 'Secreto del sur');

    $missing = $this->actingAs($admin)->get('/proyectos/999999999999999999')->assertNotFound();
    $page = $this->get("/proyectos/{$foreign->id}")->assertNotFound()->assertDontSee('Secreto del sur');

    expect($page->getContent())->toBe($missing->getContent());
});

test('CA-47: un proyecto propio sin rol se rechaza', function (string $who) {
    [$organization, $admin] = orgAdmin();
    [$ana, $leo] = [member($organization), member($organization)];
    $project = project($admin, $ana);
    // Tener un rol en otro no abre este.
    project($admin, $leo, name: 'Web de ayuda');

    $this->actingAs($who === 'quien administra' ? $admin : $leo)->get("/proyectos/{$project->id}")
        ->assertForbidden()->assertDontSee('App de reservas');
})->with(['una persona', 'quien administra']);

test('RF-34: la página de un proyecto se abre con el permiso de ver el panel', function () {
    [$organization, $admin] = orgAdmin();
    $leo = member($organization);
    $project = project($admin, $admin, members: [$leo]);
    $this->actingAs($leo)->get("/proyectos/{$project->id}")->assertOk();

    Role::findByName(ProjectRole::Member->value)->revokePermissionTo(ProjectPermission::ViewDashboard->value);

    asPerson($this, $leo)->get("/proyectos/{$project->id}")->assertForbidden();
});

test('CA-52: quien administra HoldBy no abre la página de un proyecto', function () {
    [, $admin] = orgAdmin();
    $project = project($admin, $admin);

    $this->actingAs(holdByAdmin())->get("/proyectos/{$project->id}")->assertForbidden()->assertDontSee('App de reservas');
});

test('RF-34: «Mis proyectos» no hace una consulta por cada uno', function () {
    [, $admin] = orgAdmin();
    $count = function () use ($admin): int {
        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->actingAs($admin)->get('/proyectos')->assertOk();

        return count(DB::getQueryLog());
    };
    project($admin, $admin, name: 'Uno');
    $one = $count();
    foreach (['Dos', 'Tres', 'Cuatro'] as $name) {
        project($admin, $admin, name: $name);
    }

    expect($count())->toBe($one);
});
