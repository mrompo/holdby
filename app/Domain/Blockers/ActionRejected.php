<?php

declare(strict_types=1);

namespace App\Domain\Blockers;

use DomainException;

/** Lo que se quería hacer no se puede desde el estado en que está el bloqueo. */
final class ActionRejected extends DomainException
{
    public function __construct(public readonly BlockerAction $action, public readonly BlockerStatus $status)
    {
        parent::__construct("«{$action->value}» no se puede hacer con un bloqueo en «{$status->label()}».");
    }
}
