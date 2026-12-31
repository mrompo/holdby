<?php

declare(strict_types=1);

namespace App\Domain\Blockers;

use DomainException;

/** Un bloqueo al que le falta algo, con todo lo que hay que cambiar de una vez. */
final class BlockerRejected extends DomainException
{
    /** @param array<string, BlockerProblem> $problems Por el nombre del dato en NewBlocker. El de una opción, «options.0». */
    public function __construct(public readonly array $problems)
    {
        parent::__construct('Al bloqueo le falta algo: '.implode(', ', array_keys($problems)).'.');
    }
}
