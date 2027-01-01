<?php

// Quién corrige un bloqueo, desde qué estados y qué consta que ha cambiado (RF-08).

use App\Domain\Blockers\ActionRejected;
use App\Domain\Blockers\AnswerOption;
use App\Domain\Blockers\AnswerType;
use App\Domain\Blockers\BlockerAction;
use App\Domain\Blockers\BlockerChange;
use App\Domain\Blockers\BlockerContent;
use App\Domain\Blockers\BlockerField;
use App\Domain\Blockers\BlockerStatus;
use App\Domain\Blockers\NewBlocker;
use App\Domain\Projects\ProjectPermission;

/** Lo que dice un bloqueo, con lo que se cambie. */
function blockerContent(array $changes = []): BlockerContent
{
    return new BlockerContent(...[
        'feature' => 'Pago con tarjeta',
        'stopped' => 'La pantalla de pago',
        'decision' => 'Qué tarjetas se admiten',
        'context' => 'El proveedor cobra más por una de ellas',
        'consequence' => 'El pago con tarjeta no sale en marzo',
        'options' => [new AnswerOption('Todas', true), new AnswerOption('Solo dos')],
        'suggestedArea' => null,
        'suggestedDeadline' => null,
        ...$changes,
    ]);
}

test('RF-08: se corrige lo que está por aprobar o devuelto, y queda por aprobar', function (BlockerStatus $from) {
    expect(BlockerAction::Correct->appliedTo($from))->toBe(BlockerStatus::PendingApproval);
})->with([BlockerStatus::PendingApproval, BlockerStatus::Returned]);

test('T6: en los demás estados, corregir se rechaza con un error', function (BlockerStatus $from) {
    expect(fn () => BlockerAction::Correct->appliedTo($from))->toThrow(ActionRejected::class, $from->label());
})->with(array_filter(BlockerStatus::cases(), fn (BlockerStatus $status): bool => ! in_array($status, [BlockerStatus::PendingApproval, BlockerStatus::Returned], true)));

test('RF-08: a quien lo creó le basta con seguir creando en el proyecto; los demás tienen que poder aprobarlo', function () {
    expect(BlockerAction::Correct->requires(byCreator: true))->toBe(ProjectPermission::CreateBlockers)
        ->and(BlockerAction::Correct->requires(byCreator: false))->toBe(ProjectPermission::ApproveBlockers)
        ->and(BlockerAction::Create->requires(byCreator: true))->toBe(ProjectPermission::CreateBlockers);
});

test('CA-78: consta cada cosa que cambia, con lo que ponía antes y lo que pone después', function (string $name, BlockerField $field, mixed $after) {
    $before = blockerContent();

    expect($before->changesTo(blockerContent([$name => $after])))->toEqual([new BlockerChange($field, $before->{$name}, $after)]);
})->with([
    'la feature' => ['feature', BlockerField::Feature, 'Avisos'],
    'qué está parado' => ['stopped', BlockerField::Stopped, 'El pago'],
    'qué hay que decidir' => ['decision', BlockerField::Decision, 'Otra cosa'],
    'el contexto' => ['context', BlockerField::Context, 'Otro contexto'],
    'qué pasa si no llega' => ['consequence', BlockerField::Consequence, 'Se retrasa'],
    'el texto de una opción' => ['options', BlockerField::Options, [new AnswerOption('Todas', true), new AnswerOption('Solo tres')]],
    'la opción recomendada' => ['options', BlockerField::Options, [new AnswerOption('Todas'), new AnswerOption('Solo dos', true)]],
    'el orden de las opciones' => ['options', BlockerField::Options, [new AnswerOption('Solo dos'), new AnswerOption('Todas', true)]],
    'a texto libre' => ['options', BlockerField::Options, []],
    'el área sugerida' => ['suggestedArea', BlockerField::SuggestedArea, 'Legal'],
    'la fecha sugerida' => ['suggestedDeadline', BlockerField::SuggestedDeadline, '2026-03-09'],
]);

test('CA-78: una opción que es un número también consta si se escribe de otra forma', function () {
    [$before, $after] = [[new AnswerOption('10'), new AnswerOption('20')], [new AnswerOption('10.0'), new AnswerOption('20')]];

    expect(blockerContent(['options' => $before])->changesTo(blockerContent(['options' => $after])))->toHaveCount(1);
});

test('CA-78: varios cambios salen en el orden de la pantalla, y sin cambios no sale nada', function () {
    $changes = blockerContent()->changesTo(blockerContent(['suggestedArea' => 'Legal', 'stopped' => 'El pago', 'context' => 'Otro']));

    expect(array_map(fn (BlockerChange $change): BlockerField => $change->field, $changes))
        ->toBe([BlockerField::Stopped, BlockerField::Context, BlockerField::SuggestedArea])
        ->and(blockerContent()->changesTo(blockerContent()))->toBe([]);
});

test('RF-18: un cambio que no se aprecia se explica', function (BlockerField $field, mixed $before, mixed $after, bool $unseen) {
    expect((new BlockerChange($field, $before, $after))->isUnseen())->toBe($unseen)
        ->and((new BlockerChange($field, $after, $before))->isUnseen())->toBe($unseen);
})->with([
    'un espacio de más' => [BlockerField::Stopped, 'El pago', 'El  pago', true],
    'un espacio de otro tipo' => [BlockerField::Decision, 'El pago', "El\u{00A0}pago", true],
    'un salto de línea' => [BlockerField::Context, 'Uno. Dos.', "Uno.\n\nDos.", true],
    'algo que no se ve' => [BlockerField::Consequence, 'El pago', "El pa\u{200B}go", true],
    'una marca que solo dice hacia dónde se lee' => [BlockerField::Context, 'Llama al 600', "Llama al \u{202A}600\u{202C}\u{200E}", true],
    'letras puestas del revés' => [BlockerField::Context, 'a bc z', "a \u{202E}bc\u{202C} z", false],
    'un trozo que se lee de derecha a izquierda' => [BlockerField::Context, 'a (b) z', "a \u{2067}(b)\u{2069} z", false],
    'dónde acaban las letras del revés' => [BlockerField::Context, "a \u{202E}bc\u{202C}de z", "a \u{202E}bcde\u{202C} z", false],
    'un paréntesis que se lee de derecha a izquierda' => [BlockerField::Context, 'a (b) z', "a \u{202B}(b)\u{202C} z", false],
    'una resta con una marca de derecha a izquierda' => [BlockerField::Context, 'de 12 - 3 a 4', "de \u{200F}12 - 3\u{200F} a 4", false],
    'una resta con una marca árabe' => [BlockerField::Context, 'de 12 - 3 a 4', "de \u{061C}12 - 3\u{061C} a 4", false],
    'un espacio junto a letras del revés' => [BlockerField::Context, "a \u{202E}bc\u{202C} z", "a  \u{202E}bc\u{202C} z", true],
    'algo que no se ve junto a letras del revés' => [BlockerField::Context, "a \u{202E}bc\u{202C} de", "a \u{202E}bc\u{202C} d\u{200B}e", true],
    'un espacio en árabe' => [BlockerField::Context, 'مرحبا بالعالم', 'مرحبا  بالعالم', true],
    'un hueco de otro tipo en árabe' => [BlockerField::Context, 'مرحبا بالعالم', "مرحبا\u{2800}بالعالم", true],
    'algo que no se ve en hebreo' => [BlockerField::Context, 'שלום עולם', "שלום עו\u{200B}לם", true],
    'dos letras árabes que dejan de unirse' => [BlockerField::Context, 'سلام', "سل\u{200C}ام", false],
    'una letra árabe que se une' => [BlockerField::Context, 'سلام', "سلا\u{200D}م", false],
    'dos letras hindis que dejan de unirse' => [BlockerField::Context, 'क्षत्रिय', "क्\u{200C}षत्रिय", false],
    'un espacio en un texto persa con letras sin unir' => [BlockerField::Context, "می\u{200C}خواهم برویم", "می\u{200C}خواهم  برویم", true],
    'algo que no se ve en un texto hindi' => [BlockerField::Context, 'क्षत्रिय', "क्षत्रि\u{200B}य", true],
    'una marca de unión donde las letras no se unen' => [BlockerField::Context, 'El pago', "El pa\u{200D}g\u{200C}o", true],
    'una marca de unión en hebreo' => [BlockerField::Context, 'שלום', "של\u{200C}ום", true],
    'una mayúscula' => [BlockerField::Stopped, 'El pago', 'El Pago', false],
    'una tilde' => [BlockerField::Stopped, 'Si', 'Sí', false],
    'una bandera por otra' => [BlockerField::Context, "\u{1F3F4}\u{E0067}\u{E0062}\u{E0065}\u{E006E}\u{E0067}\u{E007F}", "\u{1F3F4}\u{E0067}\u{E0062}\u{E0073}\u{E0063}\u{E0074}\u{E007F}", false],
    'una familia y sus personas' => [BlockerField::Context, "\u{1F468}\u{200D}\u{1F467}", "\u{1F468}\u{1F467}", false],
    'un espacio junto a un emoji' => [BlockerField::Context, "Vale \u{2764}\u{FE0F}", "Vale  \u{2764}\u{FE0F}", true],
    'un espacio que separa dos palabras' => [BlockerField::Stopped, 'El pago', 'Elpago', false],
    'una palabra y un espacio' => [BlockerField::Stopped, 'El pago', 'El  cobro', false],
    'un espacio en una opción' => [BlockerField::Options, [new AnswerOption('A b'), new AnswerOption('C')], [new AnswerOption('A  b'), new AnswerOption('C')], true],
    'un espacio en una opción y otra que cambia' => [BlockerField::Options, [new AnswerOption('A b'), new AnswerOption('C')], [new AnswerOption('A  b'), new AnswerOption('D')], false],
    'un espacio en una opción y la recomendada' => [BlockerField::Options, [new AnswerOption('A b'), new AnswerOption('C')], [new AnswerOption('A  b', true), new AnswerOption('C')], false],
    'una opción más' => [BlockerField::Options, [new AnswerOption('A'), new AnswerOption('B')], [new AnswerOption('A'), new AnswerOption('B'), new AnswerOption('C')], false],
    'a texto libre' => [BlockerField::Options, [new AnswerOption('A'), new AnswerOption('B')], [], false],
    'el área, que se elige' => [BlockerField::SuggestedArea, 'Legal', 'Le  gal', false],
    'una fecha que no había' => [BlockerField::SuggestedDeadline, null, '2027-01-11', false],
]);

test('RF-18: con letras que se leen de derecha a izquierda, cualquier marca de dirección cuenta', function (string $letters, string $mark) {
    $change = new BlockerChange(BlockerField::Context, "ver {$letters} - {$letters} hoy", "ver {$letters}{$mark} - {$letters} hoy");

    expect($change->isUnseen())->toBeFalse();
})->with(['hebreo' => 'שלום', 'árabe' => 'مرحبا', 'siríaco' => 'ܫܠܡܐ', 'thaana' => 'ދިވެހި', 'n’ko' => 'ߒߞߏ'])
    ->with(['U+061C' => "\u{061C}", 'U+200E' => "\u{200E}", 'U+200F' => "\u{200F}", 'U+202A' => "\u{202A}", 'U+202D' => "\u{202D}", 'U+2066' => "\u{2066}", 'U+2068' => "\u{2068}"]);

test('RF-08: cambia el texto cuando cambia algo que lee quien responde, y no con una sugerencia', function () {
    $text = array_filter(BlockerField::cases(), fn (BlockerField $field): bool => $field->isText());

    expect(array_values($text))->toBe([
        BlockerField::Feature, BlockerField::Stopped, BlockerField::Decision, BlockerField::Context, BlockerField::Consequence, BlockerField::Options,
    ]);
});

test('RF-08: cada cosa que se puede cambiar tiene su nombre', function () {
    expect(array_map(fn (BlockerField $field): string => $field->label(), BlockerField::cases()))->toBe([
        'Feature', 'Qué está parado', 'Qué hay que decidir', 'Qué necesita saber quien responde', 'Qué pasa si no llega',
        'Cómo se responde', 'Área sugerida', 'Fecha sugerida',
    ]);
});

test('RF-08: lo que se envía se compara ya limpio, con los nombres de su feature y de su área', function () {
    $written = new NewBlocker(7, ' La pantalla de pago ', 'Qué tarjetas se admiten', 'El proveedor cobra más por una de ellas', 'El pago con tarjeta no sale en marzo',
        AnswerType::Options, [new AnswerOption('Todas ', true), new AnswerOption('Solo dos')], 3, new DateTimeImmutable('2026-03-09 10:00'), new DateTimeImmutable('2026-03-02'));

    expect($written->content('Pago con tarjeta', 'Legal'))->toEqual(blockerContent(['suggestedArea' => 'Legal', 'suggestedDeadline' => '2026-03-09']));
});
