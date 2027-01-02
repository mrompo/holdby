<?php

// Qué hace falta para aprobar un bloqueo y desde qué estado se puede (RF-06).

use App\Domain\Blockers\ActionRejected;
use App\Domain\Blockers\Approval;
use App\Domain\Blockers\ApprovalProblem;
use App\Domain\Blockers\ApprovalRejected;
use App\Domain\Blockers\BlockerAction;
use App\Domain\Blockers\BlockerStatus;
use App\Domain\Projects\ProjectPermission;

/** Una aprobación completa, con lo que se cambie. */
function writtenApproval(array $changes = []): Approval
{
    return new Approval(...[
        'areaId' => 3,
        'personId' => 8,
        'summary' => 'No se puede cobrar con tarjeta',
        'deadline' => new DateTimeImmutable('2026-03-09'),
        'today' => new DateTimeImmutable('2026-03-02'),
        ...$changes,
    ]);
}

/** @return array<string, ApprovalProblem> */
function approvalProblems(array $changes): array
{
    try {
        writtenApproval($changes);
    } catch (ApprovalRejected $rejected) {
        return $rejected->problems;
    }

    return [];
}

test('CA-02: con área, persona, resumen y fecha, la aprobación está completa', function () {
    $approval = writtenApproval(['summary' => "  No se puede\u{00A0}cobrar "]);

    expect([$approval->areaId, $approval->personId, $approval->summary, $approval->deadline->format('Y-m-d')])
        ->toBe([3, 8, "No se puede\u{00A0}cobrar", '2026-03-09']);

    // Un signo que se ve no se pierde, aunque esté en un extremo.
    expect(writtenApproval(['summary' => " \u{0601} ٢٠٢٧ \u{06DD} "])->summary)->toBe("\u{0601} ٢٠٢٧ \u{06DD}");
});

test('CA-01: lo que falta se dice todo de una vez', function () {
    expect(approvalProblems(['areaId' => null, 'personId' => null, 'summary' => " \u{200B} ", 'deadline' => null]))->toBe([
        'areaId' => ApprovalProblem::MissingArea,
        'personId' => ApprovalProblem::MissingPerson,
        'summary' => ApprovalProblem::MissingSummary,
        'deadline' => ApprovalProblem::MissingDeadline,
    ]);
});

test('CA-01: cada cosa que falta basta para rechazarla', function (string $name, mixed $value, ApprovalProblem $problem) {
    expect(approvalProblems([$name => $value]))->toBe([$name => $problem]);
})->with([
    'sin área' => ['areaId', null, ApprovalProblem::MissingArea],
    'sin persona' => ['personId', null, ApprovalProblem::MissingPerson],
    'sin resumen' => ['summary', '', ApprovalProblem::MissingSummary],
    'sin fecha' => ['deadline', null, ApprovalProblem::MissingDeadline],
]);

test('RNF-04: el resumen tiene un máximo y va en una línea', function () {
    $longest = str_repeat('ñ', Approval::SUMMARY_MAX_LENGTH);

    expect(approvalProblems(['summary' => $longest]))->toBe([])
        ->and(approvalProblems(['summary' => "{$longest}a"]))->toBe(['summary' => ApprovalProblem::TooLongSummary])
        ->and(approvalProblems(['summary' => "Dos\nlíneas"]))->toBe(['summary' => ApprovalProblem::Unusable])
        ->and(ApprovalProblem::TooLongSummary->message())->toContain((string) Approval::SUMMARY_MAX_LENGTH);
});

test('RF-06: la fecha límite es posterior a hoy', function (string $deadline, bool $isValid) {
    // La hora no cuenta: es un día.
    $problems = approvalProblems(['deadline' => new DateTimeImmutable($deadline), 'today' => new DateTimeImmutable('2026-03-02 18:00')]);

    expect($problems)->toBe($isValid ? [] : ['deadline' => ApprovalProblem::PastDeadline]);
})->with([['2026-03-01', false], ['2026-03-02 23:59', false], ['2026-03-03', true]]);

test('CA-01: cada motivo se explica', function (ApprovalProblem $problem) {
    expect($problem->message())->toEndWith('.')->and(strlen($problem->message()))->toBeGreaterThan(20);
})->with(ApprovalProblem::cases());

test('CA-01: el rechazo dice qué hay que cambiar', function () {
    expect(fn () => writtenApproval(['areaId' => null, 'deadline' => null]))->toThrow(ApprovalRejected::class, 'areaId, deadline');
});

test('CA-02: se aprueba lo que está por aprobar, y queda esperando', function () {
    expect(BlockerAction::Approve->appliedTo(BlockerStatus::PendingApproval))->toBe(BlockerStatus::Waiting);
});

test('T3: en los demás estados, aprobar se rechaza con un error', function (BlockerStatus $from) {
    expect(fn () => BlockerAction::Approve->appliedTo($from))->toThrow(ActionRejected::class, $from->label());
})->with(array_filter(BlockerStatus::cases(), fn (BlockerStatus $status): bool => $status !== BlockerStatus::PendingApproval));

test('CA-03: aprobar pide el permiso de aprobar, también a quien lo creó', function () {
    expect(BlockerAction::Approve->requires(byCreator: true))->toBe(ProjectPermission::ApproveBlockers)
        ->and(BlockerAction::Approve->requires(byCreator: false))->toBe(ProjectPermission::ApproveBlockers);
});
