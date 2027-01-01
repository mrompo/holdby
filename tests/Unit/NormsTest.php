<?php

// Normas de docs/normas que se comprueban leyendo los archivos.

const FUNCTION_CALL = '(?<!->|::|function )\b';

const COLOUR_NAMES = 'aliceblue|antiquewhite|aqua|aquamarine|azure|beige|bisque|black|blanchedalmond|blue|blueviolet|brown|'
    .'burlywood|cadetblue|chartreuse|chocolate|coral|cornflowerblue|cornsilk|crimson|cyan|darkblue|darkcyan|'
    .'darkgoldenrod|darkgr[ae]y|darkgreen|darkkhaki|darkmagenta|darkolivegreen|darkorange|darkorchid|darkred|'
    .'darksalmon|darkseagreen|darkslateblue|darkslategr[ae]y|darkturquoise|darkviolet|deeppink|deepskyblue|'
    .'dimgr[ae]y|dodgerblue|firebrick|floralwhite|forestgreen|fuchsia|gainsboro|ghostwhite|gold|goldenrod|'
    .'gr[ae]y|green|greenyellow|honeydew|hotpink|indianred|indigo|ivory|khaki|lavender|lavenderblush|lawngreen|'
    .'lemonchiffon|lightblue|lightcoral|lightcyan|lightgoldenrodyellow|lightgr[ae]y|lightgreen|lightpink|'
    .'lightsalmon|lightseagreen|lightskyblue|lightslategr[ae]y|lightsteelblue|lightyellow|lime|limegreen|linen|'
    .'magenta|maroon|mediumaquamarine|mediumblue|mediumorchid|mediumpurple|mediumseagreen|mediumslateblue|'
    .'mediumspringgreen|mediumturquoise|mediumvioletred|midnightblue|mintcream|mistyrose|moccasin|navajowhite|'
    .'navy|oldlace|olive|olivedrab|orange|orangered|orchid|palegoldenrod|palegreen|paleturquoise|palevioletred|'
    .'papayawhip|peachpuff|peru|pink|plum|powderblue|purple|rebeccapurple|red|rosybrown|royalblue|saddlebrown|'
    .'salmon|sandybrown|seagreen|seashell|sienna|silver|skyblue|slateblue|slategr[ae]y|snow|springgreen|'
    .'steelblue|tan|teal|thistle|tomato|turquoise|violet|wheat|white|whitesmoke|yellow|yellowgreen';

/** @return array<string, string> Las migraciones propias, sin las que trae Laravel. */
function ownMigrations(): array
{
    return array_filter(
        projectFiles('database/migrations/*.php'),
        fn (string $path): bool => ! str_contains($path, '/0001_01_01_'),
        ARRAY_FILTER_USE_KEY,
    );
}

/** Un estilo o un color escrito en la vista. «url(#…)» apunta a un degradado del propio dibujo, con variables. */
const OWN_STYLE = '/[\s:]style\s*=|@style\b|<style\b|\b(fill|stroke|color|bgcolor|stop-color)\s*=\s*["\'](?!none|currentColor|var\(|url\(#[^)"\']*\)\s*["\'])/i';

test('C2: solo la infraestructura lee el reloj', function () {
    $files = array_filter(
        projectFiles('app/*.php') + projectFiles('routes/*.php'),
        fn (string $path): bool => ! str_starts_with($path, 'app/Infrastructure/'),
        ARRAY_FILTER_USE_KEY,
    );
    $date = '(DateTime|DateTimeImmutable|Carbon|CarbonImmutable)';
    // Solo se admite una fecha completa o una variable: «now», «12:00» o solo la zona horaria leen el reloj.
    $isGiven = '(?!\s*+([\'"]\d{4}-\d|\$))';

    // $clock->now() se permite: es el reloj inyectado.
    $clock = '('.implode('|', [
        FUNCTION_CALL.'(now|today|time|date|microtime|hrtime|strtotime|getdate|date_create|date_create_immutable)\(',
        '\w::(now|today|tomorrow|yesterday)\(',
        "{$date}::(parse|make)\\({$isGiven}",
        "new\\s+\\\\?{$date}\\b(\\({$isGiven}|(?!\\())",
    ]).')';

    expect(linesMatching("/{$clock}/", $files))->toBe([])
        // En las vistas, solo lo que ejecuta Blade: «Date.now()» es del navegador y «wire:click="today()"», una acción del componente.
        ->and(linesMatching("/(\{\{[^}]*|@\w+\h*\([^\n]*){$clock}/", projectFiles('resources/views/*.blade.php')))->toBe([]);
});

test('RNF-06: las variables de entorno solo se leen en config', function () {
    $files = projectFiles('app/*.php') + projectFiles('routes/*.php')
        + projectFiles('database/*.php') + projectFiles('resources/views/*.php');

    expect(linesMatching('/'.FUNCTION_CALL.'env\(|\bEnv::get\(/', $files))->toBe([]);
});

test('C6: no queda código de depuración de Laravel', function () {
    $files = projectFiles('app/*.php') + projectFiles('routes/*.php')
        + projectFiles('database/*.php') + projectFiles('resources/views/*.php');

    expect(linesMatching('/'.FUNCTION_CALL.'(dd|ddd|dump|ray|var_dump|print_r)\(|->(dd|dump)\(|@(dd|dump)\b/', $files))->toBe([]);
});

test('C2: las rutas no consultan la base de datos ni envían correos', function () {
    expect(linesMatching('/\b(DB|Mail|Notification)::/', projectFiles('routes/*.php')))->toBe([]);
});

/** Las formas de preguntar por un permiso o un rol de un proyecto, o de darlo, sin pasar por ProjectPermissions. */
function projectPermissionCalls(): string
{
    return implode('|', [
        'setPermissionsTeamId',
        '\\b(has|check)(Any|All)?(Direct)?PermissionTo\\(',
        '\\bhas(Any|All)?(Direct)?Permissions?\\(',
        '\\bhas(Any|All|Exact)?Roles?\\(',
        // Leer sus roles o permisos tampoco vale: sin proyecto indicado salen vacíos, sin avisar.
        '\\bget(Role|Permission)Names\\(|\\bget(All|Direct)Permissions\\(|\\bgetPermissionsViaRoles\\(',
        // También si se guardan en una variable para mirarlos después. «$this->permissions->allows(» es el sitio único.
        '->(roles|permissions)\\b(?!\\()(?<!\\$this->permissions(?=->allows\\())',
        '::(role|permission|withoutRole|withoutPermission)\\(',
        '@(has)?(any|all|exact)?(role|permission)s?\\b',
        // Cargar la relación por su nombre, o filtrar por ella, es leerla igual.
        '\\b(with|load|loadMissing|whereHas|orWhereHas|whereDoesntHave|withCount|getRelation|getRelationValue)\\(\\s*\\[?\\s*[\'"](roles|permissions)\\b',
        '->(role|permission|withoutRole|withoutPermission)\\(',
        // Dar o quitar por la librería.
        '\\b(assign|sync|remove)Roles?\\(|\\b(give|revoke|sync)Permissions?(To)?\\(',
        // Un permiso de proyecto preguntado a las puertas de Laravel o en el middleware responde siempre que no.
        '[\'"](view_dashboard|create_blockers|create_features|propose_delays|decide_delays|approve_blockers|return_blockers|discard_blockers|cancel_blockers|review_answers|close_features|reopen_features|add_members)[\'"]',
        // En las puertas el permiso va primero; en el sitio único, «allows» lo recibe el último.
        '\\b(can|cannot|canany)\\(.*ProjectPermission::|\\b(allows|denies|authorize)\\(\\s*\\[?\\s*ProjectPermission::',
        // Ni en una variable: a las puertas solo se les pregunta por una capacidad escrita ahí mismo, entre comillas.
        '\\b(can|cannot|canAny|canany)\\(\\s*(?:\\w+:\\s*)?\\[?\\s*(?![\'"\\s\\[]|\\w+:\\s)',
        '\\b(can|cannot|canAny|canany|allows|denies|authorize|check|any|none|inspect|using)\\(\\s*(?:\\w+:\\s*)?\\[?\\s*[^,()]*->value\\b',
        '\\bGate::(?:forUser\\([^()]*\\)->)?(allows|denies|authorize|check|any|none|inspect)\\(\\s*(?:\\w+:\\s*)?\\[?\\s*(?![\'"\\s\\[]|\\w+:\\s)',
        '[\'"]can:([\'"]\\s*\\.|\\{?\\$)',
        '\\bcan:(view_dashboard|create_blockers|create_features|propose_delays|decide_delays|approve_blockers|return_blockers|discard_blockers|cancel_blockers|review_answers|close_features|reopen_features|add_members)\\b',
        '[\'"](role|permission|role_or_permission):',
    ]);
}

// Comprobado en otro sitio, la librería respondería con el proyecto que hubiera quedado, o con ninguno.
test('C2: los permisos de un proyecto se comprueban en un único sitio', function () {
    $files = array_diff_key(
        projectFiles('app/*.php') + projectFiles('routes/*.php') + projectFiles('resources/views/*.php'),
        array_flip(['app/Infrastructure/Projects/ProjectPermissions.php', 'app/Domain/Projects/ProjectPermission.php']),
    );
    $tables = '\\bmodel_has_(roles|permissions)\\b|\\brole_has_permissions\\b';
    // Solo quien lee y escribe el equipo usa la relación y su tabla. Tampoco él comprueba permisos.
    $others = array_diff_key($files, array_flip(['app/Infrastructure/Projects/ProjectTeam.php']));

    expect($files)->not->toBeEmpty()
        ->and(linesMatching('/'.projectPermissionCalls().'/', $files))->toBe([])
        ->and(linesMatching("/->(roles|permissions)\\(\\)|{$tables}/", $others))->toBe([]);
});

test('C2: un permiso de proyecto preguntado por otro camino se reconoce', function (string $code, bool $isWrong) {
    expect(linesMatching('/'.projectPermissionCalls().'/', ['x.php' => $code]))->toBe($isWrong ? ['x.php:1'] : []);
})->with([
    'a la persona, por su valor' => ['$person->can($permission->value)', true],
    'a la persona, en una variable' => ['$person->can($ability)', true],
    'a la persona, con el nombre del argumento' => ['$person->can(abilities: $permission->value)', true],
    'en una lista' => ['$person->canAny([$permission->value])', true],
    'en varias líneas' => ["\$person->cannot(\n    \$permission->value,\n)", true],
    'por el caso del enum' => ['$person->can(ProjectPermission::AddMembers->value)', true],
    'en una vista' => ['@can($permission->value)', true],
    'a las puertas' => ['Gate::allows($permission->value, $project)', true],
    'a las puertas, en una variable' => ['Gate::authorize($ability)', true],
    'a las puertas de otra persona' => ['Gate::forUser($person)->check($ability)', true],
    'desde el controlador' => ['$this->authorize($permission->value)', true],
    'en una ruta' => ['->can($permission->value)', true],
    'en el middleware' => ["'can:'.\$permission->value", true],
    'en el middleware, dentro del texto' => ['"can:{$permission->value}"', true],
    'con su clase' => ['Authorize::using($permission->value)', true],
    'por su nombre' => ["\$person->can('add_members')", true],
    'en el sitio único' => ['$this->permissions->allows($person, $project, $permission)', false],
    'en el sitio único, con el caso' => ['$permissions->allows($person, $project, ProjectPermission::AddMembers)', false],
    'una capacidad de la app' => ["\$person->can('administer-organization')", false],
    'una capacidad de la app en una vista' => ["@can('administer-organization')", false],
    'una capacidad de la app en una ruta' => ["Route::middleware('can:administer-organization')", false],
]);

/**
 * Lo que cambia un bloqueo o su historial sin pasar por la guarda del modelo (ADR 0012).
 *
 * Buscar antes el modelo solo cuenta si es en la misma consulta: por eso se siguen sus llamadas, con sus paréntesis.
 */
const SKIPS_GUARD = <<<'REGEX'
    /(?(DEFINE)
        (?<text> '(?:[^'\\]|\\.)*+' | "(?:[^"\\]|\\.)*+" )
        (?<arguments> \( (?: (?&text) | (?&arguments) | [^()] )*+ \) )
        (?<call> ->(?!(?:find\w*|first\w*|sole)\()\w+ )
    )
    \b(save|update|create|delete|push|increment|decrement)Quietly\(
    | \bwithoutEvents\(
    | \b(Blocker|BlockerEvent)::(query|where\w*)(?&arguments)
        (?: \)*+ (?&call)(?&arguments)? )*
        (?: (?&call)(?: \( (?> (?&text) | (?&arguments) | [^()] )*? )+ )?
        \)*+ ->(update|upsert|increment|decrement|touch|updateOrInsert)\(
    | \btable\(\s*['"]blocker
    /x
    REGEX;

/** Cada instrucción en una sola línea, para que una consulta partida en varias no se escape. */
function inOneLine(string $code): string
{
    return (string) preg_replace(['/\s*\n\s*->/', '/(?<![;{}\s])\s*\n\s*/'], ['->', ' '], $code);
}

test('T6: ningún cambio de un bloqueo se salta la guarda de sus estados', function () {
    expect(linesMatching(SKIPS_GUARD, array_map(inOneLine(...), projectFiles('app/*.php') + projectFiles('routes/*.php'))))->toBe([]);
});

test('T6: una forma de saltarse la guarda se reconoce', function (string $code, bool $skips) {
    expect(preg_match(SKIPS_GUARD, inOneLine($code)) === 1)->toBe($skips);
})->with([
    ['$blocker->saveQuietly();', true],
    ['$blocker->updateQuietly([]);', true],
    ['Blocker::withoutEvents(fn () => $blocker->save());', true],
    ["Blocker::query()->where('id', 1)->update(['status' => 'resolved']);", true],
    ["Blocker::where('id', 1)->update([]);", true],
    ["DB::table('blockers')->where('id', 1)->update([]);", true],
    'partida en varias líneas' => ["Blocker::query()\n    ->where('id', 1)\n    ->update([]);", true],
    'con los argumentos partidos' => ["Blocker::query()\n    ->where(\n        'id', 1,\n    )\n    ->update([\n        'status' => 'resolved',\n    ]);", true],
    'con los argumentos partidos, por el modelo' => ["Blocker::query()\n    ->where(\n        'id', 1,\n    )\n    ->firstOrFail()\n    ->update([]);", false],
    'con una búsqueda en otra expresión de la misma lista' => ["return [\n    'updated' => Blocker::query()->whereKey(\$id)->update([]),\n    'blocker' => Blocker::query()->findOrFail(\$id),\n];", true],
    'con una búsqueda dentro de sus argumentos' => ["Blocker::query()->where('area_id', Area::query()->firstOrFail()->id)->update([]);", true],
    'dentro de una función' => ['Blocker::query()->when($late, fn ($query) => $query->update([]));', true],
    'dentro de una función que está en otra' => ["Blocker::query()->when(\$late, fn (\$query) =>\n    \$query->when(\$old, fn (\$query) =>\n        tap(\$query, fn (\$query) => \$query->update([]))\n    )\n);", true],
    'con una función ya cerrada' => ['[Blocker::query()->when($late, fn ($query) => $query->when($old, fn ($query) => $query->oldest()))->get(), $area->update([])];', false],
    'entre paréntesis' => ['(clone Blocker::query())->update([]);', true],
    'como argumento de otra función' => ["tap(Blocker::query()->where('id', 1))->where('version', 2)->update([]);", true],
    'como argumento de otra función, por el modelo' => ['tap(Blocker::query()->findOrFail($id))->update([]);', false],
    'con una propiedad en medio' => ["Blocker::query()->getQuery()->connection->table('x')->update([]);", true],
    'con un paréntesis suelto en un texto' => ["Blocker::query()->where('title', ':)')->update([]);", true],
    'otra expresión de la misma lista cambia otra cosa' => ["return [\n    'blockers' => Blocker::query()->get(),\n    'area' => \$area->update([]),\n];", false],
    'dos instrucciones seguidas' => ["Blocker::query()->get();\n\$area->update([]);", false],
    ["Blocker::query()->where('id', 1)->get();", false],
    ['Blocker::query()->findOrFail($id)->update([]);', false],
    ['$blocker->update([]);', false],
]);

test('C2: solo hay una forma de saber si dos textos se leen igual', function () {
    // La de las contraseñas es otra regla: compara una con el nombre y el correo de su dueño.
    $others = array_diff_key(projectFiles('app/*.php'), array_flip(['app/Domain/Writing/Text.php', 'app/Domain/Access/PasswordPolicy.php']));

    expect(linesMatching('/\bNormalizer\b|\\\\p\{(DI|Cf)\}/', $others))->toBe([]);
});

test('C2: las vistas no contienen código PHP', function () {
    expect(linesMatching('/<\?(php|=)|@php\b/', projectFiles('resources/views/*.php')))->toBe([]);
});

test('C10: las vistas no llevan estilos propios', function () {
    expect(linesMatching(OWN_STYLE, projectFiles('resources/views/*.blade.php')))->toBe([]);
});

test('C10: una referencia a un degradado vale solo si es todo el color', function (string $view, int $found) {
    expect(preg_match(OWN_STYLE, $view))->toBe($found);
})->with([
    'referencia' => ['<rect fill="url(#face)"/>', 0],
    'referencia con un identificador de la vista' => ['<rect fill="url(#{{ $id }}-rim)"/>', 0],
    'con un color de respaldo' => ['<rect fill="url(#face) #ff0000"/>', 1],
]);

test('C10: las pantallas usan los componentes en lugar de repetir su HTML', function () {
    $screens = array_filter(
        projectFiles('resources/views/*.blade.php'),
        fn (string $path): bool => ! str_starts_with($path, 'resources/views/components/hb/'),
        ARRAY_FILTER_USE_KEY,
    );
    $pieces = 'icon|button|card|field|input|select|header|actionbar|topbar|sidenav|tabbar|badge|logo|tile|board|options|status|key|wordmark';

    expect($screens)->not->toBeEmpty()
        ->and(linesMatching("/\bhb-({$pieces})(?![a-z])/", $screens))->toBe([]);
});

test('C10: los iconos que se usan existen en el sistema de diseño', function () {
    $names = usedIcons(implode("\n", projectFiles('resources/views/*.blade.php')));

    expect(designSystemIcons())->not->toBeEmpty()
        ->and($names)->not->toBeEmpty()
        ->and(array_values(array_diff($names, designSystemIcons())))->toBe([]);
});

test('C10: un icono se reconoce con comillas dobles o simples', function (string $view) {
    expect(usedIcons($view))->toBe(['missing']);
})->with([
    '<x-hb.icon name="missing" />',
    "<x-hb.icon name='missing' />",
    '<x-hb.button icon="missing">Crear</x-hb.button>',
    "<x-hb.button icon='missing'>Crear</x-hb.button>",
]);

test('C10: el nombre de un icono puede llevar guiones y números', function () {
    expect(designSystemIcons(".hb-icon--arrow-left { }\n.hb-icon--step2 { }"))->toBe(['arrow-left', 'step2']);
});

test('RNF-04: las vistas no muestran texto sin filtrar', function () {
    expect(linesMatching('/\{!!/', projectFiles('resources/views/*.blade.php')))->toBe([]);
});

// Laravel no comprueba el testigo durante las pruebas: ninguna otra vería un formulario sin él.
/** Los atributos de una etiqueta, aunque lleven un «>» entre comillas. */
const TAG_ATTRIBUTES = '\b(?:"[^"]*"|\'[^\']*\'|[^>"\'])*+>';

/** El valor de un atributo, sin confundirlo con otro que acabe igual, como «data-id». */
function attribute(string $tag, string $name): ?string
{
    return preg_match('/(?<![\w:-])'.$name.'\s*=\s*(["\']?)(.*?)\1(?=[\s\/>])/is', $tag, $value) === 1 ? $value[2] : null;
}

/** @return array{int, int} Cuántos formularios de una vista envían datos y cuántos de ellos van sin testigo. */
function countForms(string $view): array
{
    // Un cierre comentado cortaría el formulario antes de tiempo.
    $view = (string) preg_replace('/<!--.*?-->/s', '', $view);
    // Lo que hay en «@verbatim» no se compila, y en un área de texto el testigo sería texto.
    $view = (string) preg_replace_callback('/@verbatim\b.*?@endverbatim\b|<textarea\b.*?<\/textarea>/si', fn (array $block): string => str_replace('@csrf', '', $block[0]), $view);
    preg_match_all('/<form\b.*?<\/form>/si', $view, $forms);
    // Uno sin cerrar no se habría mirado.
    expect($forms[0])->toHaveCount(preg_match_all('/<form\b/i', $view));

    // Un botón de fuera también envía el formulario que nombra.
    preg_match_all('/<[a-z][\w.:-]*'.TAG_ATTRIBUTES.'/i', $view, $tags);
    $whole = array_map(function (string $form) use ($tags): string {
        preg_match('/^<form'.TAG_ATTRIBUTES.'/i', $form, $opening);
        $id = attribute($opening[0] ?? '', 'id');

        return $form.implode('', array_filter($tags[0], fn (string $tag): bool => $id !== null && attribute($tag, 'form') === $id));
    }, $forms[0]);

    $sending = array_filter($whole, fn (string $form): bool => preg_match('/(?<![\w-])(form)?method\s*=(?!\s*["\']?get\b)/i', $form) === 1);
    // Uno escapado con otra arroba no cuenta.
    $without = array_filter($sending, fn (string $form): bool => preg_match('/(?<!@)@csrf\b/', $form) !== 1);

    return [count($sending), count($without)];
}

test('RNF-04: cada formulario que envía datos lleva su testigo', function () {
    $forms = array_map(countForms(...), projectFiles('resources/views/*.blade.php'));

    expect(array_sum(array_column($forms, 0)))->toBeGreaterThan(0)
        ->and(array_keys(array_filter($forms, fn (array $count): bool => $count[1] > 0)))->toBe([]);
});

test('RNF-04: un formulario sin testigo se reconoce se escriba como se escriba', function (string $view, bool $isMissing) {
    expect(countForms($view)[1])->toBe($isMissing ? 1 : 0);
})->with([
    'sin él' => ['<form method="post"></form>', true],
    'comentado' => ['<form method="post"><!-- @csrf --></form>', true],
    'escapado' => ['<form method="post">@@csrf</form>', true],
    'con el método calculado' => ['<form method="{{ $method }}"></form>', true],
    'sin compilar' => ['<form method="post">@verbatim @csrf @endverbatim</form>', true],
    'entero sin compilar' => ['@verbatim <form method="post">@csrf</form> @endverbatim', true],
    'con un botón que envía' => ['<form method="get"><button formmethod="post">Enviar</button></form>', true],
    'con un botón de fuera que envía' => ['<form id="alta"></form><button form="alta" formmethod="post">Enviar</button>', true],
    'dentro de un área de texto' => ['<form method="post"><textarea name="nota">@csrf</textarea></form>', true],
    'con él' => ['<form method="POST">@csrf</form>', false],
    'con él y un botón de fuera' => ['<form id="alta">@csrf</form><button form="alta" formmethod="post">Enviar</button>', false],
    'con un botón de fuera para otro' => ['<form id="busca"></form><form id="alta">@csrf</form><button form="alta" formmethod="post">Enviar</button>', false],
    'con él y un área de texto' => ['<form method="post">@csrf<textarea name="nota"></textarea></form>', false],
    'con un atributo que se parece' => ['<form method="get" data-method="post"></form>', false],
    'con un cierre comentado' => ['<form method="post"><!-- </form> -->@csrf</form>', false],
    'de búsqueda' => ['<form method="get"></form>', false],
    'sin método' => ['<form data-demo></form>', false],
]);

test('C10: un comentario de CSS dentro de una cadena no esconde código', function () {
    $css = <<<'CSS'
        .x::before { content: "/*"; }
        .y { color: #fff; }
        /* fuera */
        CSS;

    expect(withoutComments('x.css', $css))->toContain('content: "/*"', 'color: #fff')->not->toContain('fuera');
});

test('C10: los colores solo se definen en el sistema de diseño', function () {
    $files = array_diff_key(
        projectFiles('public/css/*.css'),
        array_flip(['public/css/tokens.css', 'public/css/holdby.css']),
    );
    $literal = '(#[0-9a-f]{3,8}\b|\b(rgba?|hsla?|hwb|lab|lch|oklab|oklch|color)\(|(?<![\w-])('.COLOUR_NAMES.')(?![\w-]))';

    expect($files)->not->toBeEmpty()
        // Termina en «;» o «}»: así un selector como «a:hover #cada {» no cuenta.
        ->and(linesMatching("/:[^;{}]*{$literal}[^{};]*[;}]/i", $files))->toBe([])
        ->and(linesMatching('/(?<=[\s;{])([a-z-]*color|fill|stroke|background)\s*:\s*+(?!var\(|url\(|none|transparent|currentColor|inherit)/i', $files))->toBe([]);
});

test('C5: las fechas con hora guardan la zona', function () {
    expect(linesMatching('/->(timestamps?|nullableTimestamps|dateTimes?|softDeletes(DateTime)?)\(/i', ownMigrations()))->toBe([]);
});

test('C5: cada migración se puede deshacer', function () {
    $withoutDown = array_filter(
        ownMigrations(),
        fn (string $content): bool => preg_match('/function down\(\)[^{]*\{\s*+[^}]/', $content) !== 1,
    );

    expect(array_keys($withoutDown))->toBe([]);
});

test('C5: el nombre de cada prueba empieza por su criterio', function () {
    $files = projectFiles('tests/*Test.php');
    $criterion = '[\'"](CA-\d{2,3}|RNF-\d{2}|RF-\d{2}|T\d{1,2}|C\d{1,2}): ';

    expect($files)->not->toBeEmpty()
        ->and(linesMatching("/^\\h*(test|it|arch)\\(\\s*+(?!\\)|{$criterion})/m", $files))->toBe([]);
});

/**
 * «expect($x)->not->toContain('a', 'b')» solo falla si están todos: con que falte uno, pasa.
 *
 * @param  array<string, string>  $files
 * @return list<string> «archivo:línea» de cada una.
 */
function negatedLists(array $files): array
{
    $found = [];

    foreach ($files as $path => $content) {
        $tokens = array_values(array_filter(PhpToken::tokenize($content), fn (PhpToken $token): bool => ! $token->isIgnorable()));
        $texts = array_map(fn (PhpToken $token): string => $token->text, $tokens);

        foreach ($tokens as $index => $token) {
            $before = implode('', array_slice($texts, max(0, $index - 5), min(5, $index)));

            if (! $token->is(['toContain', 'toContainEqual']) || preg_match('/->not(\(\))?->$/', $before) !== 1) {
                continue;
            }

            for ($depth = 0, $next = $index + 1; isset($texts[$next]); $next++) {
                // Lo escrito dentro de un texto no abre ni cierra nada.
                $sign = $tokens[$next]->is([T_ENCAPSED_AND_WHITESPACE, T_CONSTANT_ENCAPSED_STRING]) ? '' : $texts[$next];
                $depth += match ($sign) {
                    '(', '[', '{', '${', '#[' => 1,
                    ')', ']', '}' => -1,
                    default => 0,
                };

                if ($depth === 0) {
                    break;
                }

                // Una coma al final no añade nada. Con «...» no se sabe cuántos son.
                if ($depth === 1 && ($sign === '...' || ($sign === ',' && $texts[$next + 1] !== ')'))) {
                    $found[] = "{$path}:{$token->line}";

                    break;
                }
            }
        }
    }

    return $found;
}

test('C5: lo que no debe aparecer se comprueba de uno en uno', function () {
    $files = projectFiles('tests/*.php');

    expect($files)->not->toBeEmpty()
        ->and(negatedLists($files))->toBe([]);
});

test('C5: una lista negada se reconoce se escriba como se escriba', function (string $code, bool $isList) {
    expect(negatedLists(['x.php' => '<?php expect($x)'.$code.';']))->toBe($isList ? ['x.php:1'] : []);
})->with([
    'dos valores' => ["->not->toContain('a', 'b')", true],
    'con paréntesis' => ["->not()->toContain('a', 'b')", true],
    'en varias líneas' => ["->toBeString()->not->toContain(\n    'a',\n    'b',\n)", true],
    'una lista desplegada' => ['->not->toContain(...$words)', true],
    'con otra comparación' => ["->not->toContainEqual('a', 'b')", true],
    'un texto con variables' => ['->not->toContain("{$a}", "b")', true],
    'un paréntesis dentro de un texto con variables' => ['->not->toContain("{$a})", "b")', true],
    'una coma dentro de un texto con variables' => ['->not->toContain("{$a},")', false],
    'un valor' => ["->not->toContain('a, b')", false],
    'un valor y una coma al final' => ["->not->toContain(\n    'a',\n)", false],
    'las comas de otra llamada' => ["->not->toContain(implode(',', ['a', 'b']))", false],
    'lo que sí tiene que estar' => ["->not->toContain('a')->toContain('b', 'c')", false],
]);

test('C1: cada escenario especificado tiene una prueba con su mismo nombre', function () {
    $names = [];

    foreach (projectFiles('tests/*Test.php') as $content) {
        preg_match_all('/^\h*(?:test|it)\(\s*(?:\'((?:[^\'\\\\]|\\\\.)*)\'|"((?:[^"\\\\]|\\\\.)*)")/m', $content, $matches, PREG_SET_ORDER);
        $names = [...$names, ...array_map(fn (array $match): string => stripslashes($match[2] ?? $match[1]), $matches)];
    }

    $untested = [];

    foreach (projectFiles('openspec/specs/*.md') as $path => $content) {
        preg_match_all('/^#### Scenario: (.+)$/m', $content, $scenarios);

        foreach ($scenarios[1] as $scenario) {
            if (! in_array(trim($scenario), $names, true)) {
                $untested[] = $path.' → '.$scenario;
            }
        }
    }

    expect($untested)->toBe([]);
});

test('C14: los enlaces de la documentación llevan a algún sitio', function () {
    $root = dirname(__DIR__, 2).'/';
    $documents = projectFiles('docs/*.md') + projectFiles('.agents/*.md');

    foreach (['README.md', 'AGENTS.md'] as $path) {
        $documents[$path] = (string) file_get_contents($root.$path);
    }

    $broken = [];

    foreach ($documents as $path => $content) {
        preg_match_all('/\]\((?!https?:|mailto:|#)([^)#\s]+)/', $content, $links);

        foreach ($links[1] as $link) {
            if (! file_exists($root.dirname($path).'/'.$link)) {
                $broken[] = $path.' → '.$link;
            }
        }
    }

    expect($broken)->toBe([]);
});

test('C11: AGENTS.md cita cada norma con las carpetas a las que se aplica', function () {
    $norms = projectFiles('docs/normas/*.md');
    $guide = explode("\n", (string) file_get_contents(dirname(__DIR__, 2).'/AGENTS.md'));

    expect($norms)->not->toBeEmpty();

    foreach ($norms as $path => $content) {
        preg_match_all('#^  - "(.+?)(?:/\*\*)?"$#m', $content, $folders);
        $row = implode('', array_filter($guide, fn (string $line): bool => str_contains($line, "]({$path})")));

        expect($folders[1])->not->toBeEmpty($path);

        foreach ($folders[1] as $folder) {
            expect($row)->toContain("`{$folder}`");
        }
    }
});
