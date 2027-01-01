<?php

// El motivo con el que se devuelve o se descarta un bloqueo (RF-07).

use App\Domain\Blockers\ActionRejected;
use App\Domain\Blockers\BlockerAction;
use App\Domain\Blockers\BlockerStatus;
use App\Domain\Blockers\Reason;
use App\Domain\Blockers\ReasonRejected;
use App\Domain\Projects\ProjectPermission;

test('RNF-04: el motivo tiene un máximo y puede ir en varias líneas', function () {
    $longest = str_repeat('ñ', Reason::MAX_LENGTH);

    expect((new Reason($longest))->text)->toBe($longest)
        ->and((new Reason("  Falta el precio.\r\n\r\nY la fecha. \n"))->text)->toBe("Falta el precio.\n\nY la fecha.")
        // Un signo que se ve no se pierde, aunque esté en un extremo.
        ->and((new Reason(" \u{0601} ٢٠٢٧ \u{06DD} "))->text)->toBe("\u{0601} ٢٠٢٧ \u{06DD}")
        ->and(fn () => new Reason("{$longest}a"))->toThrow(ReasonRejected::class, 'Es demasiado largo: 2000 caracteres como máximo.');
});

test('RF-07: sin motivo no se devuelve ni se descarta', function (string $written) {
    expect(fn () => new Reason($written))->toThrow(ReasonRejected::class, 'Escribe el motivo.');
})->with(['', '   ', "\n\t\n", "\u{200B}"]);

test('RNF-04: un motivo con caracteres que no se pueden usar se rechaza', function () {
    expect(fn () => new Reason("Falta\0algo"))->toThrow(ReasonRejected::class, 'Ese texto tiene caracteres que no se pueden usar.');
});

test('T4: al devolver queda devuelto, y T5: al descartar queda descartado', function () {
    expect(BlockerAction::Return->appliedTo(BlockerStatus::PendingApproval))->toBe(BlockerStatus::Returned)
        ->and(BlockerAction::Discard->appliedTo(BlockerStatus::PendingApproval))->toBe(BlockerStatus::Discarded);
});

test('RF-07: en los demás estados, devolver y descartar se rechazan con un error', function (BlockerAction $action, BlockerStatus $from) {
    expect(fn () => $action->appliedTo($from))->toThrow(ActionRejected::class, $from->label());
})->with([[BlockerAction::Return], [BlockerAction::Discard]])
    ->with(array_map(fn (BlockerStatus $status): array => [$status], array_values(array_filter(BlockerStatus::cases(), fn (BlockerStatus $status): bool => $status !== BlockerStatus::PendingApproval))));

test('T5: de descartado no se sale', function () {
    foreach (BlockerAction::cases() as $action) {
        expect($action->origins())->not->toContain(BlockerStatus::Discarded);
    }
});

test('RF-07: devolver y descartar piden el permiso de aprobar, también a quien lo creó', function (BlockerAction $action, bool $byCreator) {
    expect($action->requires($byCreator))->toBe(ProjectPermission::ApproveBlockers);
})->with([[BlockerAction::Return], [BlockerAction::Discard]])->with([[true], [false]]);
