<?php

// Corregir un bloqueo: qué se guarda, qué consta en el historial y qué se rechaza (RF-08).

use App\Application\Blockers\NothingToCorrect;
use App\Application\Organizations\ChangedMeanwhile;
use App\Domain\Blockers\ActionRejected;
use App\Domain\Blockers\AnswerOption;
use App\Domain\Blockers\AnswerType;
use App\Domain\Blockers\BlockerAction;
use App\Domain\Blockers\BlockerChange;
use App\Domain\Blockers\BlockerField;
use App\Domain\Blockers\BlockerProblem;
use App\Domain\Blockers\BlockerRejected;
use App\Domain\Blockers\BlockerStatus;
use App\Infrastructure\Blockers\BlockerEvent;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/../SignsIn.php';
require_once __DIR__.'/../Projects.php';
require_once __DIR__.'/../Blockers.php';

beforeEach(function () {
    $this->travelTo('2026-12-31 10:00:00 UTC');
    [$this->organization, $this->admin] = orgAdmin();
    $this->leader = member($this->organization, ['name' => 'Leo']);
    $this->deputy = member($this->organization, ['name' => 'Sara']);
    $this->ana = member($this->organization, ['name' => 'Ana']);
    $this->nico = member($this->organization, ['name' => 'Nico']);
    $this->project = project($this->admin, $this->leader, $this->deputy, [$this->ana, $this->nico]);
    $this->feature = feature($this->project);
    $this->blocker = blocker($this->ana, $this->feature);
});

test('RF-08: corregir guarda lo nuevo y apunta en el historial quién, cuándo y qué ha cambiado', function () {
    $this->travelTo('2027-01-02 09:30:00 UTC');
    $web = feature($this->project, 'Web');
    $legal = area($this->organization, 'Legal');
    correct($this->leader, $this->blocker, [
        'featureId' => $web->id, 'context' => 'Una marca ya no se admite.', 'options' => [new AnswerOption('Solo dos marcas', true), new AnswerOption('Una')],
        'suggestedAreaId' => $legal->id, 'suggestedDeadline' => new DateTimeImmutable('2027-01-11'),
    ]);

    $now = $this->blocker->refresh();
    expect([$now->feature_id, $now->stopped, $now->context, $now->suggested_area_id, $now->suggested_deadline?->format('Y-m-d'), $now->status, $now->created_by_id])
        ->toBe([$web->id, 'La pantalla de pago', 'Una marca ya no se admite.', $legal->id, '2027-01-11', BlockerStatus::PendingApproval, $this->ana->id])
        ->and($now->options()->get()->map(fn ($option): array => [$option->position, $option->text, $option->is_recommended])->all())
        ->toBe([[1, 'Solo dos marcas', true], [2, 'Una', false]]);

    $event = BlockerEvent::query()->orderByDesc('id')->firstOrFail();
    expect(BlockerEvent::query()->count())->toBe(2)
        ->and([$event->blocker_id, $event->organization_id, $event->actor_id, $event->action])
        ->toBe([$this->blocker->id, $this->organization->id, $this->leader->id, BlockerAction::Correct])
        ->and($event->occurred_at->equalTo('2027-01-02 09:30:00 UTC'))->toBeTrue()
        ->and($event->corrections())->toEqual([
            new BlockerChange(BlockerField::Feature, 'Pago con tarjeta', 'Web'),
            new BlockerChange(BlockerField::Context, 'Cada marca tiene su comisión.', 'Una marca ya no se admite.'),
            new BlockerChange(BlockerField::Options, [new AnswerOption('Todas', true), new AnswerOption('Solo dos marcas')], [new AnswerOption('Solo dos marcas', true), new AnswerOption('Una')]),
            new BlockerChange(BlockerField::SuggestedArea, null, 'Legal'),
            new BlockerChange(BlockerField::SuggestedDeadline, null, '2027-01-11'),
        ]);
});

test('RF-08: un contador sube con cualquier cambio y el otro solo con el texto', function (array $data, int $textVersion) {
    correct($this->ana, $this->blocker, $data);

    expect([$this->blocker->refresh()->version, $this->blocker->text_version])->toBe([2, $textVersion]);
})->with([
    'un texto' => [fn () => ['decision' => 'Otra'], 2],
    'la feature' => [fn () => ['featureId' => feature($this->project, 'Web')->id], 2],
    'una opción' => [fn () => ['options' => [new AnswerOption('Todas', true), new AnswerOption('Ninguna')]], 2],
    'a texto libre' => [fn () => ['answerType' => AnswerType::FreeText], 2],
    'un texto y una sugerencia a la vez' => [fn () => ['decision' => 'Otra', 'suggestedAreaId' => area($this->organization, 'Legal')->id], 2],
    'solo el área sugerida' => [fn () => ['suggestedAreaId' => area($this->organization, 'Legal')->id], 1],
    'solo la fecha sugerida' => [fn () => ['suggestedDeadline' => new DateTimeImmutable('2027-01-11')], 1],
]);

test('RF-08: corregir uno devuelto sube el contador aunque solo cambie una sugerencia, y queda por aprobar', function () {
    putInStatus($this->blocker, BlockerStatus::Returned);
    correct($this->ana, $this->blocker, ['suggestedDeadline' => new DateTimeImmutable('2027-01-11')]);

    expect([$this->blocker->refresh()->status, $this->blocker->version, $this->blocker->text_version])->toBe([BlockerStatus::PendingApproval, 2, 1]);
});

test('RF-08: al pasar a texto libre y volver, las opciones se quitan y se ponen', function () {
    correct($this->ana, $this->blocker, ['answerType' => AnswerType::FreeText]);
    expect($this->blocker->options()->count())->toBe(0)->and($this->blocker->refresh()->answer_type)->toBe(AnswerType::FreeText);

    correct($this->ana, $this->blocker, []);
    expect($this->blocker->options()->pluck('text')->all())->toBe(['Todas', 'Solo dos marcas'])->and($this->blocker->refresh()->answer_type)->toBe(AnswerType::Options);
});

test('RF-08: escribir la tilde aparte no cuenta como un cambio', function () {
    correct($this->ana, $this->blocker, ['decision' => '¿Sí o no?']);

    expect(fn () => correct($this->ana, $this->blocker, ['decision' => "¿Si\u{0301} o no?"]))->toThrow(NothingToCorrect::class);
});

test('RF-08: sin cambiar nada no se guarda nada, tampoco si está devuelto', function (BlockerStatus $status) {
    putInStatus($this->blocker, $status);
    $before = everythingBlocked();

    expect(fn () => correct($this->ana, $this->blocker, []))->toThrow(NothingToCorrect::class)
        ->and(everythingBlocked())->toEqual($before);
})->with([BlockerStatus::PendingApproval, BlockerStatus::Returned]);

test('RF-08: repetir una corrección que ya se guardó no la apunta otra vez ni la rechaza', function () {
    correct($this->ana, $this->blocker, ['decision' => 'Otra'], seen: 1);
    $before = everythingBlocked();
    correct($this->ana, $this->blocker, ['decision' => 'Otra'], seen: 1);

    expect(everythingBlocked())->toEqual($before);
});

test('CA-79: la misma corrección, hecha por dos personas, no se le da por guardada a la segunda', function (array $data) {
    correct($this->leader, $this->blocker, ['decision' => 'Otra'], seen: 1);
    correct($this->leader, $this->blocker, $data, seen: 2);
    $before = everythingBlocked();

    expect(fn () => correct($this->ana, $this->blocker, $data, seen: 1))->toThrow(ChangedMeanwhile::class)
        ->and(everythingBlocked())->toEqual($before);
})->with([
    'las dos cambian lo mismo' => [['decision' => 'La misma']],
    'la primera lo deja como estaba y la segunda no cambia nada' => [[]],
]);

test('CA-79: una corrección sobre una versión anterior no pisa la última', function () {
    correct($this->leader, $this->blocker, ['decision' => 'La de Leo'], seen: 1);
    $before = everythingBlocked();

    expect(fn () => correct($this->ana, $this->blocker, ['context' => 'El de Ana'], seen: 1))->toThrow(ChangedMeanwhile::class)
        ->and(everythingBlocked())->toEqual($before);
});

test('CA-79: volver a lo que ponía al principio también cuenta como un cambio', function () {
    correct($this->leader, $this->blocker, ['decision' => 'La de Leo']);
    correct($this->leader, $this->blocker, []);

    expect(fn () => correct($this->ana, $this->blocker, ['context' => 'El de Ana'], seen: 1))->toThrow(ChangedMeanwhile::class);
});

test('T6: el estado se mira al guardar, aunque la versión sea la última', function (BlockerStatus $status) {
    putInStatus($this->blocker, $status);
    $before = everythingBlocked();

    expect(fn () => correct($this->leader, $this->blocker, ['decision' => 'Otra']))->toThrow(ActionRejected::class)
        ->and(everythingBlocked())->toEqual($before);
})->with(array_values(array_filter(BlockerStatus::cases(), fn (BlockerStatus $status): bool => ! in_array($status, [BlockerStatus::PendingApproval, BlockerStatus::Returned], true))));

test('CA-24: si el evento de una corrección no se puede guardar, el bloqueo tampoco cambia', function () {
    $before = everythingBlocked();
    BlockerEvent::creating(fn () => throw new RuntimeException('No se ha podido guardar'));

    try {
        expect(fn () => correct($this->ana, $this->blocker, ['decision' => 'Otra', 'options' => [new AnswerOption('A'), new AnswerOption('B')]]))->toThrow(RuntimeException::class, 'No se ha podido guardar')
            ->and(everythingBlocked())->toEqual($before);
    } finally {
        BlockerEvent::flushEventListeners();
    }
});

test('RF-08: quién puede corregir lo decide su papel en ese momento', function (string $who, bool $allowed) {
    $other = project($this->admin, $this->nico, name: 'Web');
    $person = match ($who) {
        'otro miembro' => $this->nico,
        'quien administra' => $this->admin,
        'el líder de otro proyecto' => tap(member($this->organization), fn ($person) => project($this->admin, $person, name: 'Otro')),
        default => $this->{$who},
    };
    $before = everythingBlocked();
    $correct = fn () => correct($person, $this->blocker, ['decision' => 'Otra']);

    if ($allowed) {
        $correct();
        expect($this->blocker->refresh()->decision)->toBe('Otra');
    } else {
        expect($correct)->toThrow(AuthorizationException::class)->and(everythingBlocked())->toEqual($before);
    }
})->with([
    'quien lo creó' => ['ana', true],
    'el líder' => ['leader', true],
    'el suplente' => ['deputy', true],
    'otro miembro' => ['otro miembro', false],
    'quien administra' => ['quien administra', false],
    'el líder de otro proyecto' => ['el líder de otro proyecto', false],
]);

test('RF-08: lo pedido con una cuenta que ha cambiado mientras tanto no corrige nada', function (array $change) {
    $before = everythingBlocked();
    DB::table('people')->where('id', $this->ana->id)->update($change);

    expect(fn () => correct($this->ana, $this->blocker, ['decision' => 'Otra']))->toThrow(AuthorizationException::class)
        ->and(everythingBlocked())->toEqual($before);
})->with([
    'otra contraseña' => [['password' => 'otra-huella']],
    'desactivada' => [['deactivated_at' => '2026-12-31 10:00:00+00', 'activated_at' => null, 'password' => null]],
]);

test('RNF-02: no se corrige lo de otra organización ni con nada suyo', function () {
    [$south, $southAdmin] = orgAdmin('Tienda Sur');
    $foreign = feature(project($southAdmin, $southAdmin, name: 'Sur'));
    $elsewhere = feature(project($this->admin, $this->nico, name: 'Web'));
    $shared = feature(project($this->admin, $this->ana, name: 'Otro de Ana'));
    $legal = area($south, 'Legal');
    $before = everythingBlocked();

    expect(fn () => correct($southAdmin, $this->blocker, ['decision' => 'Otra']))->toThrow(ModelNotFoundException::class)
        ->and(fn () => correct($this->ana, $this->blocker, ['featureId' => $foreign->id]))->toThrow(ModelNotFoundException::class)
        ->and(fn () => correct($this->ana, $this->blocker, ['featureId' => $elsewhere->id]))->toThrow(AuthorizationException::class)
        ->and(fn () => correct($this->ana, $this->blocker, ['featureId' => $shared->id]))->toThrow(ModelNotFoundException::class)
        ->and(fn () => correct($this->ana, $this->blocker, ['suggestedAreaId' => $legal->id]))->toThrow(ModelNotFoundException::class)
        ->and(everythingBlocked())->toEqual($before);
});

test('RNF-04: dos opciones que la base de datos ve iguales se rechazan también al corregir', function () {
    $before = everythingBlocked();

    try {
        correct($this->ana, $this->blocker, ['options' => [new AnswerOption('İ'), new AnswerOption('i')]]);
        $problems = [];
    } catch (BlockerRejected $rejected) {
        $problems = $rejected->problems;
    }

    expect($problems)->toBe(['options' => BlockerProblem::RepeatedOptions])->and(everythingBlocked())->toEqual($before);
});

/** Un evento escrito directamente en la base de datos. */
function writeEvent(mixed $test, string $action, ?string $changes, int $version): void
{
    DB::transaction(fn () => DB::table('blocker_events')->insert([
        'organization_id' => $test->organization->id, 'blocker_id' => $test->blocker->id, 'actor_id' => $test->ana->id,
        'action' => $action, 'what_changed' => $changes, 'version' => $version, 'occurred_at' => now(),
    ]));
}

test('RF-18: la base de datos no guarda una corrección que no diga qué cambió', function (string $action, ?string $changes) {
    expect(fn () => writeEvent($this, $action, $changes, $action === 'created' ? 1 : 2))->toThrow(QueryException::class, 'blocker_events_what_changed_check');
})->with([
    'corregido, sin nada' => ['corrected', null],
    'corregido, con una lista vacía' => ['corrected', '[]'],
    'corregido, con otra cosa' => ['corrected', '{"field": "context"}'],
    'creado, con cambios' => ['created', '[{"field": "context", "before": "A", "after": "B"}]'],
    'algo que no es un cambio' => ['corrected', '[1, "x"]'],
    'una lista dentro de otra' => ['corrected', '[[{"field": "context", "before": "A", "after": "B"}]]'],
    'uno bueno y uno malo' => ['corrected', '[{"field": "context", "before": "A", "after": "B"}, {}]'],
    'un campo que no existe' => ['corrected', '[{"field": "status", "before": "A", "after": "B"}]'],
    'sin campo' => ['corrected', '[{"before": "A", "after": "B"}]'],
    'sin lo de antes' => ['corrected', '[{"field": "context", "after": "B"}]'],
    'sin lo de después' => ['corrected', '[{"field": "suggested_area", "before": "A"}]'],
    'un texto que falta' => ['corrected', '[{"field": "context", "before": null, "after": "B"}]'],
    'un texto que es un número' => ['corrected', '[{"field": "stopped", "before": "A", "after": 1}]'],
    'lo mismo antes y después' => ['corrected', '[{"field": "context", "before": "A", "after": "A"}]'],
    'sin área antes ni después' => ['corrected', '[{"field": "suggested_area", "before": null, "after": null}]'],
    'una fecha que no lo es' => ['corrected', '[{"field": "suggested_deadline", "before": null, "after": "mañana"}]'],
    'una fecha que no existe' => ['corrected', '[{"field": "suggested_deadline", "before": null, "after": "2027-99-99"}]'],
    'una fecha escrita de otra forma' => ['corrected', '[{"field": "suggested_deadline", "before": null, "after": "2027-1-5"}]'],
    'una fecha que no cambia' => ['corrected', '[{"field": "suggested_deadline", "before": "2027-01-05", "after": "2027-01-05"}]'],
    'el 30 de febrero' => ['corrected', '[{"field": "suggested_deadline", "before": "2027-02-30", "after": null}]'],
    'opciones que son un texto' => ['corrected', '[{"field": "options", "before": [], "after": "A"}]'],
    'una opción que es un texto' => ['corrected', '[{"field": "options", "before": [], "after": ["A"]}]'],
    'una opción sin texto' => ['corrected', '[{"field": "options", "before": [], "after": [{"recommended": true}]}]'],
    'una opción con un texto que no lo es' => ['corrected', '[{"field": "options", "before": [{"text": null, "recommended": true}], "after": []}]'],
    'una opción que no dice si se recomienda' => ['corrected', '[{"field": "options", "before": [{"text": "A"}], "after": []}]'],
    'una opción dentro de otra lista' => ['corrected', '[{"field": "options", "before": [], "after": [[{"text": "A", "recommended": true}]]}]'],
    'un campo que es una lista' => ['corrected', '[{"field": ["context"], "before": "A", "after": "B"}]'],
    'un área que es una lista' => ['corrected', '[{"field": "suggested_area", "before": [null], "after": "B"}]'],
    'una fecha que es una lista' => ['corrected', '[{"field": "suggested_deadline", "before": null, "after": ["2027-01-11"]}]'],
    'una recomendación que no es sí o no' => ['corrected', '[{"field": "options", "before": [], "after": [{"text": "A", "recommended": "no"}]}]'],
]);

test('RF-18: la base de datos admite un cambio de cada cosa que se puede corregir', function (BlockerField $field) {
    $values = match ($field) {
        BlockerField::Options => [[], [new AnswerOption('Una', true), new AnswerOption('Dos')]],
        BlockerField::SuggestedArea => [null, 'Legal'],
        BlockerField::SuggestedDeadline => [null, '2027-01-11'],
        default => ['Antes', 'Después'],
    };
    writeEvent($this, 'corrected', json_encode(BlockerEvent::stored([new BlockerChange($field, $values[0], $values[1])])), 2);
    writeEvent($this, 'corrected', json_encode(BlockerEvent::stored([new BlockerChange($field, $values[1], $values[0])])), 3);

    expect(BlockerEvent::query()->count())->toBe(3);
})->with(BlockerField::cases());

test('RF-18: cada evento guarda a qué versión del bloqueo llega', function () {
    correct($this->ana, $this->blocker, ['decision' => 'Otra']);
    correct($this->leader, $this->blocker, ['decision' => 'Y otra']);

    expect(BlockerEvent::query()->orderBy('id')->pluck('version')->all())->toBe([1, 2, 3])
        ->and($this->blocker->refresh()->version)->toBe(3);
});

test('RF-18: la base de datos no guarda un evento con una versión imposible', function (string $action, ?string $changes, int $version) {
    expect(fn () => writeEvent($this, $action, $changes, $version))->toThrow(QueryException::class, 'blocker_events_version_check');
})->with([
    'crear es siempre la primera' => ['created', null, 2],
    'corregir nunca lo es' => ['corrected', '[{"field": "context", "before": "A", "after": "B"}]', 1],
]);

test('RF-18: un bloqueo que ya existía al llegar las correcciones consta como su primera versión', function () {
    reasonsMigration()->down();
    approvalsMigration()->down();
    correctionsMigration()->down();
    correctionsMigration()->up();
    approvalsMigration()->up();
    reasonsMigration()->up();

    expect(BlockerEvent::query()->pluck('version')->all())->toBe([1]);
});

test('RF-08: para saber si una corrección repetida es la misma se lee solo el último evento', function () {
    correct($this->ana, $this->blocker, ['decision' => 'Otra']);
    correct($this->ana, $this->blocker, ['decision' => 'Y otra']);
    $read = 0;
    BlockerEvent::retrieved(function () use (&$read): void {
        $read++;
    });

    correct($this->ana, $this->blocker, ['decision' => 'Y otra'], seen: 2);
    expect($read)->toBe(1)->and($this->blocker->refresh()->version)->toBe(3);
});

test('RF-18: la migración de las correcciones se deshace solo si no se pierde ninguna', function () {
    reasonsMigration()->down();
    approvalsMigration()->down();
    correctionsMigration()->down();
    expect(DB::table('blocker_events')->count())->toBe(1);
    correctionsMigration()->up();
    approvalsMigration()->up();
    reasonsMigration()->up();
    correct($this->ana, $this->blocker, ['decision' => 'Otra']);

    expect(fn () => correctionsMigration()->down())->toThrow(RuntimeException::class, 'No se puede deshacer')
        ->and(BlockerEvent::query()->count())->toBe(2);
});
