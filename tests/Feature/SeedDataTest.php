<?php

// Los datos de ejemplo y el archivo privado, que tienen el mismo formato. Todo lo de aquí es inventado.

use App\Application\Organizations\DeactivatePerson;
use App\Domain\Projects\ProjectPermission;
use App\Infrastructure\Access\Area;
use App\Infrastructure\Access\Organization;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Projects\Project;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

require_once __DIR__.'/../Projects.php';

beforeEach(function () {
    $this->travelTo('2026-12-31 10:00:00 UTC');
});

/** @return array<string, mixed> Una organización inventada, como la que llevaría el archivo privado. */
function inventedData(): array
{
    return ['organizations' => [[
        'name' => 'Academia Faro',
        'people' => [
            ['name' => 'Alba Ficticia', 'email' => 'alba@faro.example', 'admin' => true],
            ['name' => 'Bruno Ficticio', 'email' => 'bruno@faro.example'],
            ['name' => 'Carla Ficticia', 'email' => 'carla@faro.example'],
            ['name' => 'Dario Ficticio', 'email' => 'dario@faro.example'],
        ],
        'areas' => [
            ['name' => 'Dirección', 'people' => ['alba@faro.example']],
            ['name' => 'Contenidos', 'people' => ['bruno@faro.example', 'carla@faro.example']],
        ],
        'projects' => [
            ['name' => 'Curso nuevo', 'leader' => 'alba@faro.example', 'deputy' => 'bruno@faro.example', 'members' => ['carla@faro.example']],
            ['name' => 'Aula virtual', 'leader' => 'carla@faro.example', 'members' => ['alba@faro.example']],
        ],
    ]]];
}

/** Deja el contenido en un archivo y se lo indica a la app como archivo privado. */
function privateFile(string $content): string
{
    $path = (string) tempnam(sys_get_temp_dir(), 'datos');
    file_put_contents($path, $content);
    config(['holdby.private_data_file' => $path]);

    return $path;
}

/** @return array<string, array<string, string>> Por proyecto, el rol de cada correo. */
function teamsOf(string $organization): array
{
    $emails = Person::query()->pluck('email', 'id');

    return Project::query()
        ->where('organization_id', Organization::query()->where('name', $organization)->sole()->id)
        ->orderBy('name')
        ->get()
        ->mapWithKeys(function (Project $project) use ($emails): array {
            $team = [];

            foreach (rolesOf($project) as $personId => $role) {
                $team[$emails[$personId]] = $role;
            }

            ksort($team);

            return [$project->name => $team];
        })
        ->all();
}

/** @return array<string, int> */
function rowCounts(): array
{
    $tables = ['organizations', 'people', 'areas', 'area_person', 'projects', 'model_has_roles'];

    return array_combine($tables, array_map(fn (string $table): int => DB::table($table)->count(), $tables));
}

test('RF-02: los datos de ejemplo traen dos proyectos, con quien lidera uno y es miembro del otro', function () {
    $this->seed(DatabaseSeeder::class);

    expect(teamsOf('Organización Norte'))->toBe([
        'App de reservas' => ['leo@norte.example' => 'leader', 'vera@norte.example' => 'deputy'],
        'Web de la marca' => ['leo@norte.example' => 'member', 'vera@norte.example' => 'leader'],
    ]);
});

test('RF-01: cargar los ejemplos otra vez no repite los proyectos, ni tras cambiarles el nombre', function () {
    $this->seed(DatabaseSeeder::class);
    Project::query()->where('name', 'App de reservas')->update(['name' => 'Reservas']);
    $counts = rowCounts();

    $this->seed(DatabaseSeeder::class);

    expect(rowCounts())->toBe($counts);
});

test('RF-33: sin archivo privado solo se cargan los ejemplos', function (?string $path) {
    config(['holdby.private_data_file' => $path]);

    $this->seed(DatabaseSeeder::class);

    expect(Organization::query()->orderBy('name')->pluck('name')->all())->toBe(['Organización Norte', 'Organización Sur']);
})->with([null, '']);

test('RF-33: el archivo privado carga su organización, con áreas, quién administra y proyectos', function () {
    privateFile((string) json_encode(inventedData()));

    $this->seed(DatabaseSeeder::class);

    $alba = Person::findByEmail('alba@faro.example');
    $organization = Organization::query()->where('name', 'Academia Faro')->sole();
    expect($organization->first_admin_id)->toBe($alba->id)
        ->and($organization->administrators()->pluck('email')->all())->toBe(['alba@faro.example'])
        ->and(Area::query()->where('organization_id', $organization->id)->orderBy('name')->get()
            ->mapWithKeys(fn (Area $area): array => [$area->name => $area->people()->pluck('email')->all()])->all())
        ->toBe(['Contenidos' => ['bruno@faro.example', 'carla@faro.example'], 'Dirección' => ['alba@faro.example']])
        ->and(teamsOf('Academia Faro'))->toBe([
            'Aula virtual' => ['alba@faro.example' => 'member', 'carla@faro.example' => 'leader'],
            'Curso nuevo' => ['alba@faro.example' => 'leader', 'bruno@faro.example' => 'deputy', 'carla@faro.example' => 'member'],
        ])
        ->and(permissionsIn($alba, Project::query()->where('name', 'Curso nuevo')->sole()))->toHaveCount(count(ProjectPermission::cases()))
        ->and(permissionsIn(Person::findByEmail('dario@faro.example'), Project::query()->where('name', 'Curso nuevo')->sole()))->toBe([])
        ->and(Hash::check(DatabaseSeeder::PASSWORD, (string) $alba->password))->toBeTrue()
        ->and(Organization::count())->toBe(3);
});

test('RF-38: administran todas las personas que el archivo marca, no solo la primera', function () {
    $data = inventedData();
    $data['organizations'][0]['people'][1]['admin'] = true;
    privateFile((string) json_encode($data));

    $this->seed(DatabaseSeeder::class);

    expect(Organization::query()->where('name', 'Academia Faro')->sole()->administrators()->pluck('email')->all())
        ->toBe(['alba@faro.example', 'bruno@faro.example']);
});

test('RF-33: el archivo privado se puede cargar dos veces sin repetir nada', function () {
    privateFile((string) json_encode(inventedData()));
    $this->seed(DatabaseSeeder::class);
    $counts = rowCounts();

    $this->seed(DatabaseSeeder::class);

    expect(rowCounts())->toBe($counts);
});

test('RF-33: un archivo privado que no existe se dice y no carga nada', function () {
    config(['holdby.private_data_file' => '/no/existe.json']);

    expect(fn () => $this->seed(DatabaseSeeder::class))->toThrow(RuntimeException::class, 'No se puede leer el archivo de datos «/no/existe.json»')
        ->and(array_sum(rowCounts()))->toBe(0);
});

test('RF-33: un archivo privado mal formado dice qué falla y no carga nada', function (Closure $break, string $message) {
    $data = inventedData();
    $content = $break($data);
    privateFile(is_string($content) ? $content : (string) json_encode($data));

    expect(fn () => $this->seed(DatabaseSeeder::class))->toThrow(RuntimeException::class, $message)
        ->and(array_sum(rowCounts()))->toBe(0);
})->with([
    'áreas vacías como texto' => [function (array &$data): void {
        $data['organizations'][0]['areas'] = '';
    }, '«organizations.0.areas» está vacío'],
    'proyectos vacíos como texto' => [function (array &$data): void {
        $data['organizations'][0]['projects'] = '';
    }, '«organizations.0.projects» está vacío'],
    'miembros vacíos como texto' => [function (array &$data): void {
        $data['organizations'][0]['projects'][0]['members'] = ' ';
    }, '«organizations.0.projects.0.members» está vacío'],
    'personas de un área vacías como texto' => [function (array &$data): void {
        $data['organizations'][0]['areas'][0]['people'] = '';
    }, '«organizations.0.areas.0.people» está vacío'],
    'clave de más arriba del todo' => [function (array &$data): void {
        $data['organisations'] = [];
    }, 'Arriba del todo solo puede ir «organizations»'],
    'el nombre de una organización de ejemplo' => [function (array &$data): void {
        $data['organizations'][0]['name'] = 'organización norte';
    }, 'La organización «organización norte» está repetida'],
    'ese nombre con espacios' => [function (array &$data): void {
        $data['organizations'][0]['name'] = '  Organización Norte ';
    }, 'La organización «Organización Norte» está repetida'],
    'no es JSON' => [fn (array &$data) => '{"organizations": [', 'no es JSON válido'],
    'no es un objeto' => [fn (array &$data) => '"hola"', 'tiene que ser un objeto'],
    'sin organizaciones' => [fn (array &$data) => '{}', 'Falta «organizations»'],
    'sin nombre' => [function (array &$data): void {
        unset($data['organizations'][0]['name']);
    }, 'Falta «organizations.0.name»'],
    'nombre largo' => [function (array &$data): void {
        $data['organizations'][0]['people'][1]['name'] = str_repeat('a', 101);
    }, '«organizations.0.people.1.name» pasa de 100'],
    'proyecto de 256' => [function (array &$data): void {
        $data['organizations'][0]['projects'][1]['name'] = str_repeat('a', 256);
    }, '«organizations.0.projects.1.name» pasa de 255'],
    'proyecto de 981 miembros' => [function (array &$data): void {
        $data['organizations'][0]['projects'][1]['members'] = array_map(fn (int $i): string => "p{$i}@faro.example", range(1, 981));
    }, '«organizations.0.projects.1.members» tiene más de 980 personas'],
    'nombre en dos líneas' => [function (array &$data): void {
        $data['organizations'][0]['name'] = "Academia\nFaro";
    }, '«organizations.0.name» no puede llevar saltos'],
    'correo mal escrito' => [function (array &$data): void {
        $data['organizations'][0]['people'][1]['email'] = 'bruno';
    }, '«organizations.0.people.1.email» no es un correo'],
    'clave que no existe' => [function (array &$data): void {
        $data['organizations'][0]['projects'][0]['deputi'] = 'bruno@faro.example';
    }, '«organizations.0.projects.0» tiene que ser un objeto con solo: name, leader, deputy, members'],
    'sin administrador' => [function (array &$data): void {
        unset($data['organizations'][0]['people'][0]['admin']);
    }, 'no tiene a nadie que la administre'],
    'correo repetido' => [function (array &$data): void {
        $data['organizations'][0]['people'][3]['email'] = 'ALBA@faro.example';
    }, 'El correo «alba@faro.example» está repetido'],
    'persona desconocida en un área' => [function (array &$data): void {
        $data['organizations'][0]['areas'][0]['people'][] = 'nadie@faro.example';
    }, '«nadie@faro.example», en «organizations.0.areas.0», no está en las personas'],
    'persona desconocida en un proyecto' => [function (array &$data): void {
        $data['organizations'][0]['projects'][1]['leader'] = 'nadie@faro.example';
    }, '«nadie@faro.example», en «organizations.0.projects.1», no está en las personas'],
    'suplente que no es un correo' => [function (array &$data): void {
        // «0» es falso para PHP: sin comprobarlo, el proyecto se cargaba sin suplente.
        $data['organizations'][0]['projects'][0]['deputy'] = '0';
    }, '«organizations.0.projects.0.deputy» no es un correo'],
    'proyecto sin líder' => [function (array &$data): void {
        unset($data['organizations'][0]['projects'][1]['leader']);
    }, 'Falta «organizations.0.projects.1.leader»'],
    'dos roles en un proyecto' => [function (array &$data): void {
        $data['organizations'][0]['projects'][0]['members'][] = 'alba@faro.example';
    }, '«alba@faro.example» tiene dos roles en «organizations.0.projects.0»'],
    'dos áreas iguales' => [function (array &$data): void {
        $data['organizations'][0]['areas'][1]['name'] = 'dirección';
    }, 'El área «dirección» está repetida'],
    'dos proyectos iguales' => [function (array &$data): void {
        $data['organizations'][0]['projects'][1]['name'] = 'curso nuevo';
    }, 'El proyecto «curso nuevo» está repetido'],
    'dos organizaciones iguales' => [function (array &$data): void {
        $data['organizations'][] = ['name' => 'academia faro', 'people' => [['name' => 'Eva', 'email' => 'eva@faro.example', 'admin' => true]]];
    }, 'La organización «academia faro» está repetida'],
    'una persona de los ejemplos' => [function (array &$data): void {
        $data['organizations'][0]['people'][3]['email'] = 'nico@sur.example';
    }, '«nico@sur.example» ya es de otra organización'],
    'quien administra HoldBy' => [function (array &$data): void {
        $data['organizations'][0]['people'][3]['email'] = 'ada@holdby.example';
    }, '«ada@holdby.example» ya es de otra organización o administra HoldBy'],
]);

// A quien está desactivada no se le da ningún rol, como tampoco ningún área.
test('RF-01: al cargar proyectos se deja fuera a quien está desactivada, y no puede liderar', function () {
    privateFile((string) json_encode(inventedData()));
    $this->seed(DatabaseSeeder::class);
    DB::table('model_has_roles')->delete();
    Project::query()->delete();
    app(DeactivatePerson::class)->handle(Person::findByEmail('alba@faro.example'), Person::findByEmail('bruno@faro.example')->id);

    $this->seed(DatabaseSeeder::class);

    expect(teamsOf('Academia Faro')['Curso nuevo'])->toBe(['alba@faro.example' => 'leader', 'carla@faro.example' => 'member']);

    DB::table('model_has_roles')->delete();
    Project::query()->delete();
    app(DeactivatePerson::class)->handle(Person::findByEmail('alba@faro.example'), Person::findByEmail('carla@faro.example')->id);

    expect(fn () => $this->seed(DatabaseSeeder::class))->toThrow(RuntimeException::class, '«carla@faro.example», con la cuenta desactivada, no puede liderar «Aula virtual»')
        ->and(Project::count())->toBe(0);
});

// La caché guarda la ruta del archivo privado de quien la creó, y la base de datos de desarrollo.
test('RF-33: las pruebas no leen la configuración en caché', function () {
    expect(app()->getCachedConfigPath())->not->toBe(app()->bootstrapPath('cache/config.php'))
        ->and(app()->configurationIsCached())->toBeFalse()
        // Lo que heredan los procesos que lanzan otras pruebas.
        ->and(getenv('APP_CONFIG_CACHE'))->toBe('bootstrap/cache/testing-config.php');
});

// Vacían la base de datos al empezar: con otra, se perderían los datos de desarrollo.
test('RF-33: las pruebas se niegan a empezar en otra base de datos o con la configuración en caché', function (string $wrong, string $message) {
    match ($wrong) {
        'otra base' => config(['database.connections.pgsql.database' => 'holdby']),
        'en caché' => app()->instance('config_loaded_from_cache', true),
    };

    expect(fn () => TestCase::ensureTestDatabase(app()))->toThrow(RuntimeException::class, $message);
})->with([
    'otra base' => ['otra base', 'no en «holdby»'],
    'configuración en caché' => ['en caché', 'configuración en caché'],
]);
