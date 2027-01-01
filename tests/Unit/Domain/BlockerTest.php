<?php

use App\Domain\Blockers\AnswerOption;
use App\Domain\Blockers\AnswerType;
use App\Domain\Blockers\BlockerAction;
use App\Domain\Blockers\BlockerProblem;
use App\Domain\Blockers\BlockerRejected;
use App\Domain\Blockers\BlockerStatus;
use App\Domain\Blockers\NewBlocker;
use App\Domain\Writing\TextProblem;

/** Un bloqueo completo, con lo que se cambie. */
function writtenBlocker(array $changes = []): NewBlocker
{
    return new NewBlocker(...[
        'featureId' => 7,
        'stopped' => 'La pantalla de pago',
        'decision' => 'Qué tarjetas se admiten',
        'context' => 'El proveedor cobra más por una de ellas',
        'consequence' => 'El pago con tarjeta no sale en marzo',
        'answerType' => AnswerType::Options,
        'options' => writtenOptions('Todas', 'Solo dos'),
        'suggestedAreaId' => null,
        'suggestedDeadline' => null,
        'today' => new DateTimeImmutable('2026-03-02'),
        ...$changes,
    ]);
}

/** @return list<AnswerOption> */
function writtenOptions(string ...$texts): array
{
    return array_map(fn (string $text): AnswerOption => new AnswerOption($text), array_values($texts));
}

/** @return array<string, BlockerProblem> Lo que hay que cambiar, o nada si se crea. */
function blockerProblems(array $changes): array
{
    try {
        writtenBlocker($changes);

        return [];
    } catch (BlockerRejected $rejected) {
        return $rejected->problems;
    }
}

test('CA-74: un bloqueo completo guarda lo escrito, sin los espacios de los extremos', function () {
    $blocker = writtenBlocker([
        'stopped' => "  La pantalla de pago\u{00A0}",
        'context' => " Una línea\r\n\r\n\tOtra\rY otra \n",
        'options' => [new AnswerOption(' Todas ', true), new AnswerOption('Solo dos'), new AnswerOption('Ninguna')],
        'suggestedAreaId' => 3,
        'suggestedDeadline' => new DateTimeImmutable('2026-03-03'),
    ]);

    expect($blocker->featureId)->toBe(7)
        ->and($blocker->stopped)->toBe('La pantalla de pago')
        ->and($blocker->decision)->toBe('Qué tarjetas se admiten')
        ->and($blocker->context)->toBe("Una línea\n\n\tOtra\nY otra")
        ->and($blocker->consequence)->toBe('El pago con tarjeta no sale en marzo')
        ->and($blocker->answerType)->toBe(AnswerType::Options)
        ->and($blocker->options)->toEqual([new AnswerOption('Todas', true), new AnswerOption('Solo dos'), new AnswerOption('Ninguna')])
        ->and($blocker->suggestedAreaId)->toBe(3)
        ->and($blocker->suggestedDeadline?->format('Y-m-d'))->toBe('2026-03-03');
});

test('CA-75: con una respuesta libre, las opciones no cuentan ni se guardan', function () {
    $blocker = writtenBlocker(['answerType' => AnswerType::FreeText, 'options' => writtenOptions('', 'Una')]);

    expect($blocker->options)->toBe([])->and($blocker->answerType)->toBe(AnswerType::FreeText);
});

test('CA-76: un texto vacío o solo con espacios es lo mismo que nada', function (string $field, string $blank) {
    expect(blockerProblems([$field => $blank]))->toBe([$field => BlockerProblem::MissingText]);
})->with(['stopped', 'decision', 'context', 'consequence'])
    ->with(['nada' => '', 'espacios' => " \t\n ", 'espacios duros' => "\u{00A0}\u{3000}", 'lo que no se ve' => "\u{200B}\u{2060}\u{2800}", 'una nota sin cabeza, que tampoco' => "\u{FE0F}\u{1D159}\u{FE0F}"]);

test('CA-76: se dice de una vez todo lo que falta', function () {
    expect(blockerProblems(['featureId' => null, 'stopped' => '', 'decision' => '', 'context' => '', 'consequence' => '', 'answerType' => null, 'options' => []]))->toBe([
        'featureId' => BlockerProblem::MissingFeature,
        'stopped' => BlockerProblem::MissingText,
        'decision' => BlockerProblem::MissingText,
        'context' => BlockerProblem::MissingText,
        'consequence' => BlockerProblem::MissingText,
        'answerType' => BlockerProblem::MissingAnswerType,
    ]);
});

test('RF-05: el número de opciones y lo que se repite en ellas', function (array $options, array $problems) {
    expect(blockerProblems(['options' => $options]))->toBe($problems);
})->with([
    'ninguna' => [[], ['options' => BlockerProblem::TooFewOptions]],
    'una' => [fn () => writtenOptions('A'), ['options' => BlockerProblem::TooFewOptions]],
    'dos' => [fn () => writtenOptions('A', 'B'), []],
    'cinco' => [fn () => writtenOptions('A', 'B', 'C', 'D', 'E'), []],
    'seis' => [fn () => writtenOptions('A', 'B', 'C', 'D', 'E', 'F'), ['options' => BlockerProblem::TooManyOptions]],
    'dos iguales' => [fn () => writtenOptions('Sí, claro', 'No', "sí,\u{00A0} CLARO "), ['options' => BlockerProblem::RepeatedOptions]],
    'dos iguales, solo con un signo que se ve' => [fn () => writtenOptions("\u{06DD}", "\u{06DD} "), ['options' => BlockerProblem::RepeatedOptions]],
    'dos iguales, solo con un signo y algo que no se ve' => [fn () => writtenOptions("\u{0601}\u{0602}", "\u{0601}\u{200B}\u{0602}\u{FE0F}"), ['options' => BlockerProblem::RepeatedOptions]],
    'dos ceros, uno con algo que no se ve' => [fn () => writtenOptions('0', "0\u{FE0F}"), ['options' => BlockerProblem::RepeatedOptions]],
    'dos solo con algo que no se ve' => [fn () => writtenOptions("\u{FE0F}", "\u{FE0F}"), ['options.0' => BlockerProblem::MissingText, 'options.1' => BlockerProblem::MissingText]],
    'dos signos distintos' => [fn () => writtenOptions("\u{06DD}", "\u{0601}"), []],
    'dos iguales, una con la tilde aparte' => [fn () => writtenOptions('Sí', "Si\u{0301}"), ['options' => BlockerProblem::RepeatedOptions]],
    'dos recomendadas' => [fn () => [new AnswerOption('A', true), new AnswerOption('B', true)], ['options' => BlockerProblem::SeveralRecommended]],
    'dos vacías' => [fn () => writtenOptions('', ' '), ['options.0' => BlockerProblem::MissingText, 'options.1' => BlockerProblem::MissingText]],
    'una vacía' => [fn () => writtenOptions('A', '', 'B'), ['options.1' => BlockerProblem::MissingText]],
]);

test('RNF-04: cada texto tiene su máximo, en caracteres y no en bytes', function (string $field, int $max, BlockerProblem $problem) {
    expect(blockerProblems([$field => str_repeat('ñ', $max)]))->toBe([])
        ->and(blockerProblems([$field => str_repeat('ñ', $max + 1)]))->toBe([$field => $problem]);
})->with([
    ['stopped', 120, BlockerProblem::TooLongTitle],
    ['decision', 2000, BlockerProblem::TooLongText],
    ['context', 2000, BlockerProblem::TooLongText],
    ['consequence', 2000, BlockerProblem::TooLongText],
]);

test('RNF-04: una opción tiene 200 caracteres como máximo', function () {
    expect(blockerProblems(['options' => writtenOptions('A', str_repeat('ñ', 200))]))->toBe([])
        ->and(blockerProblems(['options' => writtenOptions('A', str_repeat('ñ', 201))]))->toBe(['options.1' => BlockerProblem::TooLongOption]);
});

test('RNF-04: lo que no es texto se rechaza', function (string $field, string $text) {
    expect(blockerProblems([$field => $text]))->toBe([$field => BlockerProblem::Unusable]);
})->with([
    'un nulo' => ['context', "Hola\0mundo"],
    'un control' => ['decision', "Hola\x1Bmundo"],
    'bytes sueltos' => ['consequence', "Hola \xFF"],
    'un salto de línea donde va una sola' => ['stopped', "La pantalla\nde pago"],
]);

test('CA-77: la fecha sugerida es posterior a hoy', function (string $deadline, array $problems) {
    // La hora no cuenta: es el día.
    expect(blockerProblems(['suggestedDeadline' => new DateTimeImmutable($deadline), 'today' => new DateTimeImmutable('2026-03-02 09:30')]))->toBe($problems);
})->with([
    'mañana' => ['2026-03-03 00:00', []],
    'hoy' => ['2026-03-02 23:59', ['suggestedDeadline' => BlockerProblem::PastDeadline]],
    'ayer' => ['2026-03-01', ['suggestedDeadline' => BlockerProblem::PastDeadline]],
]);

test('CA-76: cada motivo se explica, y los máximos son los de verdad', function () {
    $messages = array_map(fn (BlockerProblem $problem): string => $problem->message(), BlockerProblem::cases());

    expect(array_unique($messages))->toHaveCount(count(BlockerProblem::cases()))
        ->and(BlockerProblem::TooLongTitle->message())->toContain('120 caracteres')
        ->and(BlockerProblem::TooLongText->message())->toContain('2000 caracteres')
        ->and(BlockerProblem::TooLongOption->message())->toContain('200 caracteres')
        ->and(BlockerProblem::of(TextProblem::Missing, BlockerProblem::TooLongText))->toBe(BlockerProblem::MissingText);
});

test('RF-05: un bloqueo tiene los nueve estados del MVP', function () {
    expect(array_map(fn (BlockerStatus $status): string => $status->label(), BlockerStatus::cases()))->toBe([
        'Por aprobar', 'Devuelto', 'Esperando', 'Con objeción', 'Por revisar', 'Sin resolver', 'Resuelto', 'Descartado', 'Cancelado',
    ]);
});

// Cada acción nueva se añade aquí con sus estados de origen.
test('T1: los únicos cambios de estado son los de las acciones que existen', function () {
    $leads = [];

    foreach (BlockerStatus::cases() as $from) {
        foreach (BlockerStatus::cases() as $to) {
            if (BlockerAction::leads($from, $to)) {
                $leads[] = "{$from->label()} → {$to->label()}";
            }
        }
    }

    expect(BlockerAction::Create->destination())->toBe(BlockerStatus::PendingApproval)
        ->and(BlockerAction::Create->origins())->toBe([])
        ->and($leads)->toBe(['Por aprobar → Por aprobar', 'Por aprobar → Devuelto', 'Por aprobar → Esperando', 'Por aprobar → Descartado', 'Devuelto → Por aprobar']);
});
