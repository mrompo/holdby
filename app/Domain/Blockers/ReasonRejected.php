<?php

declare(strict_types=1);

namespace App\Domain\Blockers;

use App\Domain\Writing\TextProblem;
use DomainException;

/** Un motivo que no vale. Su mensaje lo lee quien lo escribe, junto al campo. */
final class ReasonRejected extends DomainException
{
    public function __construct(TextProblem $problem)
    {
        parent::__construct(match ($problem) {
            TextProblem::Missing => 'Escribe el motivo.',
            TextProblem::TooLong => 'Es demasiado largo: '.Reason::MAX_LENGTH.' caracteres como máximo.',
            TextProblem::Unusable => 'Ese texto tiene caracteres que no se pueden usar.',
        });
    }
}
