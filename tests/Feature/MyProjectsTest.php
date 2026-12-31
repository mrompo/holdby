<?php

// Cada persona ve sus proyectos y el equipo de cada uno (RF-34, RNF-02).

use App\Infrastructure\Access\Person;
use Dom\HTMLDocument;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/../SignsIn.php';
require_once __DIR__.'/../Projects.php';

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
