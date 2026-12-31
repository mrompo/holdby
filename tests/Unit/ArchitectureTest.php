<?php

// Las normas y sus motivos están en docs/normas.

arch('C2: el dominio solo depende de sí mismo y de PHP')
    ->expect('App\Domain')
    ->toOnlyUse('App\Domain')
    // Es de PHP, de su extensión intl. Aquí lo pone una librería de Symfony que ya trae Laravel, y por eso la
    // prueba no lo reconoce como propio.
    ->ignoring('Normalizer');

// Capa a capa y con toUse: «expect([a, b])->not->toBeUsedIn()» solo falla si se usan a y b a la vez.
foreach (['App\Application', 'App\Infrastructure'] as $layer) {
    arch("C2: {$layer} no conoce las pantallas")
        ->expect($layer)
        ->not->toUse(['App\Http', 'App\Livewire']);
}

foreach (['App\Http', 'App\Livewire'] as $layer) {
    arch("C2: {$layer} no usa DB, Mail ni Notification")
        ->expect($layer)
        ->not->toUse([
            'Illuminate\Support\Facades\DB',
            'Illuminate\Support\Facades\Mail',
            'Illuminate\Support\Facades\Notification',
        ]);
}

arch('C2: cada controlador atiende una sola acción')
    ->expect('App\Http\Controllers')
    ->toHaveSuffix('Controller')
    ->toBeInvokable()
    ->not->toHavePublicMethodsBesides(['__construct', '__invoke']);

arch('C2: todo el código usa tipos estrictos')
    ->expect('App')
    ->toUseStrictTypes();

arch('C6: no queda código de depuración de PHP')->preset()->php();

arch('C7: no se usan funciones inseguras')->preset()->security();

/** @return list<ReflectionClass<object>> */
function classesIn(string $directory): array
{
    return array_map(
        // app/Domain/Blocker.php → App\Domain\Blocker
        fn (string $path): ReflectionClass => new ReflectionClass(ucfirst(strtr(substr($path, 0, -4), '/', '\\'))),
        array_keys(projectFiles($directory.'/*.php')),
    );
}

test('C2: las clases son finales o abstractas', function () {
    $open = array_filter(
        classesIn('app'),
        fn (ReflectionClass $class): bool => ! $class->isFinal() && ! $class->isAbstract() && ! $class->isInterface() && ! $class->isTrait(),
    );

    expect(array_map(fn (ReflectionClass $class): string => $class->getName(), $open))->toBe([]);
});

test('C2: cada caso de uso tiene un solo método público', function () {
    $wrong = [];

    foreach (classesIn('app/Application') as $class) {
        $methods = array_diff(
            array_map(fn (ReflectionMethod $method): string => $method->getName(), $class->getMethods(ReflectionMethod::IS_PUBLIC)),
            ['__construct'],
        );
        $isData = $methods === [] && $class->getProperties(ReflectionProperty::IS_PUBLIC) !== [];
        $isSupport = $class->isInterface() || $class->isEnum() || $class->implementsInterface(Throwable::class);

        if (! $isSupport && ! $isData && array_values($methods) !== ['handle']) {
            $wrong[] = $class->getName();
        }
    }

    expect($wrong)->toBe([]);
});
