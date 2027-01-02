<?php

declare(strict_types=1);

namespace App\Domain\Blockers;

use DomainException;

/** Una aprobación a la que le falta algo, con todo lo que hay que cambiar de una vez. */
final class ApprovalRejected extends DomainException
{
    /** @param array<string, ApprovalProblem> $problems Por el nombre del dato en Approval. */
    public function __construct(public readonly array $problems)
    {
        parent::__construct('A la aprobación le falta algo: '.implode(', ', array_keys($problems)).'.');
    }
}
