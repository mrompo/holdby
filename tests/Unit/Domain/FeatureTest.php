<?php

use App\Domain\Features\FeatureDetails;
use App\Domain\Features\FeatureProblem;
use App\Domain\Features\FeatureRejected;

/** @return array<string, FeatureProblem> Lo que hay que cambiar, o nada si se guarda. */
function featureProblems(string $name, ?string $url = null): array
{
    try {
        new FeatureDetails($name, null, $url);

        return [];
    } catch (FeatureRejected $rejected) {
        return $rejected->problems;
    }
}

test('CA-73: de una feature solo hace falta el nombre', function () {
    $feature = new FeatureDetails('  Pago con tarjeta ', null, '  ');

    expect($feature->name)->toBe('Pago con tarjeta')
        ->and($feature->targetDate)->toBeNull()
        ->and($feature->taskUrl)->toBeNull()
        ->and((new FeatureDetails('Pago', taskUrl: ' https://tareas.example/1 '))->taskUrl)->toBe('https://tareas.example/1');
});

test('RNF-04: el enlace de una feature se guarda como se escribió, aunque lleve la tilde aparte', function () {
    expect((new FeatureDetails('Pago', taskUrl: "https://tareas.example/Si\u{0301} "))->taskUrl)->toBe("https://tareas.example/Si\u{0301}");
});

test('RF-03: el nombre de una feature no puede faltar ni pasar del máximo', function (string $name, array $problems) {
    expect(featureProblems($name))->toBe($problems);
})->with([
    'vacío' => ['', ['name' => FeatureProblem::MissingName]],
    'solo espacios' => [" \u{00A0} ", ['name' => FeatureProblem::MissingName]],
    'solo un signo que no cuenta al comparar nombres' => [" \u{06DD}", ['name' => FeatureProblem::MissingName]],
    'un signo que se ve en un extremo' => ["\u{0601} Plan", []],
    'con un salto de línea' => ["Pago\ncon tarjeta", ['name' => FeatureProblem::UnusableName]],
    'el máximo' => [str_repeat('ñ', FeatureDetails::NAME_MAX_LENGTH), []],
    'uno más' => [str_repeat('ñ', FeatureDetails::NAME_MAX_LENGTH + 1), ['name' => FeatureProblem::TooLongName]],
]);

test('RNF-04: solo vale un enlace https', function (string $url, ?FeatureProblem $problem) {
    expect(featureProblems('Pago', $url))->toBe($problem === null ? [] : ['taskUrl' => $problem]);
})->with([
    'https' => ['https://tareas.example/a?b=ñ#c', null],
    'http' => ['http://tareas.example', FeatureProblem::NotHttps],
    'un guion' => ['javascript:alert(1)//https://tareas.example', FeatureProblem::NotHttps],
    'sin esquema' => ['tareas.example', FeatureProblem::NotHttps],
    'sin sitio' => ['https://', FeatureProblem::NotHttps],
    'solo una ruta' => ['https:///tarea', FeatureProblem::NotHttps],
    'con espacios' => ['https://tareas.example/una tarea', FeatureProblem::NotHttps],
    'con un salto de línea' => ["https://tareas.example/\njavascript:alert(1)", FeatureProblem::NotHttps],
    'bytes sueltos' => ["https://tareas.example/\xFF", FeatureProblem::NotHttps],
    'el máximo' => ['https://'.str_repeat('a', FeatureDetails::URL_MAX_LENGTH - 8), null],
    'uno más' => ['https://'.str_repeat('a', FeatureDetails::URL_MAX_LENGTH - 7), FeatureProblem::TooLongUrl],
]);

test('RF-03: cada motivo se explica y se dicen todos a la vez', function () {
    $messages = array_map(fn (FeatureProblem $problem): string => $problem->message(), FeatureProblem::cases());

    expect(array_unique($messages))->toHaveCount(count(FeatureProblem::cases()))
        ->and(FeatureProblem::TooLongName->message())->toContain(FeatureDetails::NAME_MAX_LENGTH.' caracteres')
        ->and(array_keys(featureProblems('', 'http://tareas.example')))->toBe(['name', 'taskUrl']);
});

test('RF-03: dos features son iguales si lo es todo lo que se sabe de ellas', function () {
    $feature = new FeatureDetails('Pago', new DateTimeImmutable('2026-03-02 10:00'), 'https://tareas.example');

    expect($feature->equals(new FeatureDetails('Pago', new DateTimeImmutable('2026-03-02'), 'https://tareas.example')))->toBeTrue()
        ->and($feature->equals(new FeatureDetails('pago', new DateTimeImmutable('2026-03-02'), 'https://tareas.example')))->toBeFalse()
        ->and($feature->equals(new FeatureDetails('Pago', null, 'https://tareas.example')))->toBeFalse()
        ->and($feature->equals(new FeatureDetails('Pago', new DateTimeImmutable('2026-03-02'))))->toBeFalse();
});
