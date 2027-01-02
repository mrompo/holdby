<?php

// Nadie ve datos de otra organización (CA-58). Se abren todas las páginas con cuenta que tenga la app, así que
// una nueva queda cubierta sola: si la prueba no sabe abrirla, falla y dice qué falta.

use App\Domain\Blockers\AnswerOption;
use App\Http\Blockers\TurnDown;
use App\Http\Middleware\RequireAccount;
use App\Infrastructure\Access\Area;
use App\Infrastructure\Access\Organization;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Blockers\Blocker;
use App\Infrastructure\Features\Feature;
use App\Infrastructure\Projects\Project;
use Illuminate\Routing\Route as RegisteredRoute;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

require_once __DIR__.'/../SignsIn.php';
require_once __DIR__.'/../Projects.php';
require_once __DIR__.'/../Blockers.php';

// Solo las abre quien administra HoldBy, que ve todas las organizaciones (ADR 0015).
const HOLDBY_ADMIN_PAGES = ['organizations'];

beforeEach(function () {
    $this->travelTo('2026-03-02 09:00:00 UTC');
});

/** Una organización con algo en cada tabla que guarda cosas de una organización. */
function organizationWithEverything(string $place): Organization
{
    [$organization, $admin] = orgAdmin("Tienda {$place}", ['name' => "Administra {$place}"]);
    $domain = Str::slug($place).'.example';
    $member = member($organization, ['name' => "Miembro {$place}", 'email' => "miembro@{$domain}"]);
    $pending = member($organization, ['name' => "Pendiente {$place}", 'email' => "pendiente@{$domain}"], activated: false);
    $deputy = member($organization, ['name' => "Suplente {$place}", 'email' => "suplente@{$domain}"]);
    member($organization, ['name' => "Desactivada {$place}", 'email' => "desactivada@{$domain}", 'password' => null, 'deactivated_at' => now()], activated: false);
    linkFor($pending, $admin);
    area($organization, "Área {$place}", $admin, $member);
    $project = project($admin, $admin, $deputy, [$member], "Proyecto {$place}");
    $feature = feature($project, "Feature {$place}", taskUrl: 'https://tareas.example/'.Str::slug($place));
    blocker($member, $feature, [
        'stopped' => "Parado {$place}", 'decision' => "Decisión {$place}", 'context' => "Contexto {$place}", 'consequence' => "Consecuencia {$place}",
        'options' => [new AnswerOption("Opción una {$place}", true), new AnswerOption("Opción otra {$place}", false)],
    ]);

    return $organization;
}

/** @return list<string> Las tablas que guardan cosas de una organización, también las que se añadan. */
function organizationTables(): array
{
    return DB::table('information_schema.columns')
        ->where('table_schema', 'public')->where('column_name', 'organization_id')
        ->orderBy('table_name')->pluck('table_name')->all();
}

/** @return list<string> Todo lo escrito en las tablas de una organización. */
function textsOf(Organization $organization): array
{
    return collect(organizationTables())
        ->flatMap(fn (string $table): Collection => DB::table($table)->where('organization_id', $organization->id)->get())
        ->push(DB::table('organizations')->find($organization->id))
        ->flatMap(fn (object $row): array => array_values((array) $row))
        ->filter(fn (mixed $value): bool => is_string($value) && ! is_numeric($value) && $value !== '')
        ->unique()->values()->all();
}

/** @return array<string, list<int>> Con qué se rellena cada parte variable de una dirección. */
function addressValues(Organization $organization): array
{
    return [
        'person' => Person::query()->where('organization_id', $organization->id)->pluck('id')->all(),
        'area' => Area::query()->where('organization_id', $organization->id)->pluck('id')->all(),
        'blocker' => Blocker::query()->where('organization_id', $organization->id)->pluck('id')->all(),
        'feature' => Feature::query()->where('organization_id', $organization->id)->pluck('id')->all(),
        'project' => Project::query()->where('organization_id', $organization->id)->pluck('id')->all(),
    ];
}

/**
 * Abre cada página con cuenta como administrador y como miembro de la primera organización, con lo suyo y
 * con lo de la otra.
 *
 * @return array{list<string>, string} Lo que está mal y todo lo que enseñan las páginas.
 */
function visitEveryPage(TestCase $test, Organization $own, Organization $foreign): array
{
    // Lo que se decide sobre un bloqueo va en la dirección, pero no es de ninguna organización.
    $ownValues = [...addressValues($own), 'decision' => array_column(TurnDown::cases(), 'value')];
    $foreignValues = [...addressValues($foreign), 'decision' => []];
    $people = Person::query()->where('organization_id', $own->id)->whereNotNull('activated_at')->orderBy('id')->get();
    // Lo que tienen las dos, como los nombres de los roles, no es de nadie.
    $foreignTexts = array_diff(textsOf($foreign), textsOf($own));
    $pages = collect(Route::getRoutes()->getRoutes())->filter(fn (RegisteredRoute $route): bool => in_array('GET', $route->methods(), true)
        && ! in_array($route->getName(), RequireAccount::PUBLIC_ROUTES, true));
    $problems = [];
    $shown = '';

    foreach ($pages as $page) {
        $unknown = array_diff($page->parameterNames(), array_keys($ownValues));

        if ($unknown !== []) {
            $problems[] = "{$page->uri()}: falta decir con qué se rellena ".implode(', ', $unknown);

            continue;
        }

        // Cada dirección, y si lleva algo de la otra organización.
        $addresses = [[$page->uri(), false]];

        foreach ($page->parameterNames() as $name) {
            $fill = fn (array $address, int|string $id, bool $isForeign): array => [
                (string) preg_replace('/\{'.$name.'\??\}/', (string) $id, $address[0]), $address[1] || $isForeign,
            ];
            $addresses = collect($addresses)->flatMap(fn (array $address): array => [
                ...array_map(fn (int|string $id): array => $fill($address, $id, false), $ownValues[$name]),
                ...array_map(fn (int $id): array => $fill($address, $id, true), $foreignValues[$name]),
                // Si es opcional, también sin ella.
                ...(str_contains($address[0], "{{$name}?}") ? [[str_replace("/{{$name}?}", '', $address[0]), $address[1]]] : []),
            ])->all();
        }

        $isHoldByOnly = in_array($page->getName(), HOLDBY_ADMIN_PAGES, true);
        $opened = false;

        foreach ($people as $person) {
            foreach ($addresses as [$address, $isForeign]) {
                $response = asPerson($test, $person)->get($address);

                // Lo ajeno no sale tampoco en un error.
                $content = html_entity_decode((string) $response->getContent(), ENT_QUOTES | ENT_HTML5);

                foreach ($foreignTexts as $text) {
                    // En JSON, como el estado de Livewire, una tilde va escrita de otra forma.
                    if (str_contains($content, $text) || str_contains($content, trim((string) json_encode($text), '"'))) {
                        $problems[] = "{$page->uri()}: enseña «{$text}»";
                    }
                }

                if ($isHoldByOnly && $response->getStatusCode() !== 403) {
                    $problems[] = "{$page->uri()}: la abre quien no administra HoldBy";
                }

                if ($response->getStatusCode() !== 200) {
                    continue;
                }

                if ($isForeign) {
                    $problems[] = "{$page->uri()}: se abre con algo de otra organización";
                } else {
                    $opened = true;
                }

                $shown .= $content;
            }
        }

        if (! $opened && ! $isHoldByOnly) {
            $problems[] = "{$page->uri()}: no la ha podido abrir nadie, así que no se ha comprobado";
        }
    }

    return [array_values(array_unique($problems)), $shown];
}

test('CA-58: ninguna página enseña nada de otra organización', function () {
    $north = organizationWithEverything('Norte');
    $south = organizationWithEverything('Sur');

    // Una tabla nueva sin datos de la otra organización no demostraría nada.
    foreach (organizationTables() as $table) {
        expect(DB::table($table)->where('organization_id', $south->id)->exists())
            ->toBeTrue("Faltan datos en «{$table}»: añádelos a organizationWithEverything()");
    }

    expect(textsOf($south))->toContain('Tienda Sur', 'Miembro Sur', 'miembro@sur.example', 'Área Sur', 'Proyecto Sur', 'Feature Sur', 'Parado Sur', 'Contexto Sur', 'Opción una Sur');

    [$problems, $shown] = visitEveryPage($this, $north, $south);

    expect($problems)->toBe([])
        // Las páginas tenían algo que enseñar.
        ->and($shown)->toContain('Administra Norte', 'Miembro Norte', 'pendiente@norte.example', 'Área Norte', 'Proyecto Norte', 'Feature Norte', 'Parado Norte', 'Contexto Norte', 'Opción una Norte');
});

test('CA-58: una página nueva queda cubierta sin tocar la prueba', function () {
    $north = organizationWithEverything('Norte');
    $south = organizationWithEverything('Sur');
    Route::middleware('web')->group(function (): void {
        Route::get('/lista-nueva', fn () => Area::query()->pluck('name')->map(e(...))->implode(', '));
        Route::get('/ficha-nueva/{project}', fn () => Person::query()->pluck('email')->implode(', '));
        Route::get('/otra-ficha/{desconocido}', fn () => 'Nada');
        Route::get('/datos-nuevos', fn () => Area::query()->pluck('name'));
        Route::get('/ficha-ajena/{project}', fn (string $project) => Project::query()->findOrFail($project)->name);
        Route::get('/ficha-prohibida/{project}', function (string $project) {
            $name = Project::query()->findOrFail($project)->name;

            return response($name, $name === 'Proyecto Norte' ? 200 : 403);
        });
        Route::get('/cerrada', fn () => abort(403));
        Route::get('/ficha-opcional/{project?}', fn (?string $project = null) => $project === null ? Project::query()->pluck('name')->implode(', ') : abort(404));
        Route::get('/de-holdby', fn () => response(Project::query()->pluck('name')->implode(', '), 403))->name('organizations');
    });

    [$problems] = visitEveryPage($this, $north, $south);

    expect($problems)->toEqualCanonicalizing([
        'lista-nueva: enseña «Área Sur»',
        'ficha-nueva/{project}: enseña «tienda-sur@tienda.example»',
        'ficha-nueva/{project}: enseña «miembro@sur.example»',
        'ficha-nueva/{project}: enseña «pendiente@sur.example»',
        'ficha-nueva/{project}: enseña «suplente@sur.example»',
        'ficha-nueva/{project}: enseña «desactivada@sur.example»',
        'ficha-nueva/{project}: se abre con algo de otra organización',
        'datos-nuevos: enseña «Área Sur»',
        'ficha-ajena/{project}: se abre con algo de otra organización',
        'ficha-ajena/{project}: enseña «Proyecto Sur»',
        'ficha-prohibida/{project}: enseña «Proyecto Sur»',
        'otra-ficha/{desconocido}: falta decir con qué se rellena desconocido',
        'cerrada: no la ha podido abrir nadie, así que no se ha comprobado',
        'ficha-opcional/{project?}: enseña «Proyecto Sur»',
        'de-holdby: enseña «Proyecto Sur»',
    ]);
});
