<?php

// Ayudas para las pruebas de las features y los bloqueos.

use App\Application\Blockers\ApproveBlocker;
use App\Application\Blockers\CorrectBlocker;
use App\Application\Blockers\CreateBlocker;
use App\Application\Blockers\TurnDownBlocker;
use App\Domain\Blockers\AnswerOption;
use App\Domain\Blockers\AnswerType;
use App\Domain\Blockers\Approval;
use App\Domain\Blockers\BlockerAction;
use App\Domain\Blockers\BlockerStatus;
use App\Domain\Blockers\NewBlocker;
use App\Domain\Blockers\Reason;
use App\Infrastructure\Access\Area;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Blockers\Blocker;
use App\Infrastructure\Features\Feature;
use App\Infrastructure\Projects\Project;
use App\Infrastructure\Time\Clock;
use App\Livewire\BlockerForm;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

function blockersMigration(): Migration
{
    return require database_path('migrations/2026_12_31_100000_create_features_and_blockers.php');
}

function correctionsMigration(): Migration
{
    return require database_path('migrations/2026_12_31_110000_add_corrections_to_blocker_events.php');
}

function approvalsMigration(): Migration
{
    return require database_path('migrations/2027_01_01_000000_add_approvals_to_blockers.php');
}

function reasonsMigration(): Migration
{
    return require database_path('migrations/2027_01_01_100000_add_reasons_to_blocker_events.php');
}

function feature(Project $project, string $name = 'Pago con tarjeta', ?string $targetDate = null, ?string $taskUrl = null): Feature
{
    return Feature::query()->create([
        'organization_id' => $project->organization_id, 'project_id' => $project->id,
        'name' => $name, 'target_date' => $targetDate, 'task_url' => $taskUrl,
    ]);
}

/** @param array<string, mixed> $data Lo que cambia de un bloqueo completo, por el nombre de cada dato de NewBlocker. */
function newBlocker(Feature $feature, array $data = []): NewBlocker
{
    return new NewBlocker(...[
        'featureId' => $feature->id,
        'stopped' => 'La pantalla de pago',
        'decision' => '¿Qué tarjetas se admiten?',
        'context' => 'Cada marca tiene su comisión.',
        'consequence' => 'El pago con tarjeta se retrasa.',
        'answerType' => AnswerType::Options,
        'options' => [new AnswerOption('Todas', true), new AnswerOption('Solo dos marcas', false)],
        'suggestedAreaId' => null,
        'suggestedDeadline' => null,
        'today' => app(Clock::class)->today(),
        ...$data,
    ]);
}

/** @param array<string, mixed> $data */
function blocker(Person $creator, Feature $feature, array $data = [], ?string $submissionId = null): Blocker
{
    return app(CreateBlocker::class)->handle($creator, $feature->project_id, $submissionId ?? (string) Str::uuid(), newBlocker($feature, $data));
}

/** Uno que se crea ya aprobado, para preguntar a Marta por «Legal», salvo lo que se diga. Usa lo que prepara cada prueba. */
function createApproved(object $test, ?string $submissionId = null, ?Person $person = null, ?Person $assignee = null, string $seenFeature = 'Pago con tarjeta'): Blocker
{
    return app(CreateBlocker::class)->handle(
        $person ?? $test->leader, $test->project->id, $submissionId ?? (string) Str::uuid(), newBlocker($test->feature), newApproval($test->legal, $assignee ?? $test->marta), $seenFeature,
    );
}

/**
 * Lo corrige directamente, sin pasar por la pantalla.
 *
 * @param  array<string, mixed>  $data  Lo que cambia, por el nombre de cada dato de NewBlocker.
 * @param  int|null  $seen  La versión que se había leído; si no se dice, la última.
 */
function correct(Person $person, Blocker $blocker, array $data, ?int $seen = null): void
{
    app(CorrectBlocker::class)->handle($person, $blocker->id, $seen ?? $blocker->refresh()->version, newBlocker($blocker->feature, $data));
}

/** Una aprobación completa para preguntar a esa persona por esa área, salvo lo que se diga. */
function newApproval(Area $area, Person $person, array $data = []): Approval
{
    return new Approval(...[
        'areaId' => $area->id,
        'personId' => $person->id,
        'summary' => 'No se puede cobrar con tarjeta',
        'deadline' => new DateTimeImmutable('2027-01-11'),
        'today' => app(Clock::class)->today(),
        ...$data,
    ]);
}

/**
 * Lo aprueba directamente, sin pasar por la pantalla.
 *
 * @param  int|null  $seen  La versión que se había leído; si no se dice, la última.
 * @param  string|null  $seenFeature  El nombre de la feature que se había leído; si no se dice, el de ahora.
 */
function approve(Person $person, Blocker $blocker, Approval $approval, ?int $seen = null, ?string $seenFeature = null): void
{
    $blocker->refresh();
    app(ApproveBlocker::class)->handle($person, $blocker->id, $seen ?? $blocker->version, $seenFeature ?? $blocker->feature->name, $approval);
}

/**
 * Lo devuelve o lo descarta directamente, sin pasar por la pantalla.
 *
 * @param  int|null  $seen  La versión que se había leído; si no se dice, la última.
 */
function turnDown(Person $person, Blocker $blocker, BlockerAction $action, string $reason = 'Falta el precio.', ?int $seen = null): void
{
    app(TurnDownBlocker::class)->handle($person, $blocker->id, $seen ?? $blocker->refresh()->version, $action, new Reason($reason));
}

/** El estado, puesto en la base de datos. Lo que espera necesita saber a quién: si no se ha dicho, a quien lo creó. */
function putInStatus(Blocker $blocker, BlockerStatus $status): Blocker
{
    DB::table('blockers')->where('id', $blocker->id)->update(['status' => $status->value]
        + ($status === BlockerStatus::Waiting && $blocker->refresh()->assignee_id === null ? [
            'area_id' => Area::query()->firstOrCreate(['organization_id' => $blocker->organization_id, 'name' => 'Área que responde'])->id,
            'assignee_id' => $blocker->created_by_id, 'summary' => 'No se puede cobrar', 'deadline' => '2027-01-11',
        ] : []));

    return $blocker->refresh();
}

/** El formulario de un bloqueo, abierto por esa persona. */
function blockerForm(Person $person, Project $project): Testable
{
    return Livewire::actingAs($person)->test(BlockerForm::class, ['projectId' => $project->id]);
}

/** El formulario para corregirlo, abierto por esa persona. */
function correctionForm(Person $person, Blocker $blocker): Testable
{
    return Livewire::actingAs($person)->test(BlockerForm::class, ['projectId' => $blocker->project_id, 'blockerId' => $blocker->id]);
}

/** El formulario con un bloqueo de respuesta libre completo, salvo lo que se diga. */
function filledBlockerForm(Person $person, Feature $feature, array $data = []): Testable
{
    return blockerForm($person, Project::query()->findOrFail($feature->project_id))->set([
        'featureId' => (string) $feature->id,
        'stopped' => 'La pantalla de pago',
        'consequence' => 'El pago con tarjeta se retrasa.',
        'decision' => '¿Qué tarjetas se admiten?',
        'context' => 'Cada marca tiene su comisión.',
        'answerType' => 'free_text',
        ...$data,
    ]);
}

/** @return array<string, list<array<string, mixed>>> Todo lo guardado de features y bloqueos. */
function everythingBlocked(): array
{
    return array_map(
        fn (string $table): array => DB::table($table)->orderBy('id')->get()->map(fn (object $row): array => (array) $row)->all(),
        array_combine($tables = ['features', 'blockers', 'blocker_options', 'blocker_events'], $tables),
    );
}
