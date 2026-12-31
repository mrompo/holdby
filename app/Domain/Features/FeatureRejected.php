<?php

declare(strict_types=1);

namespace App\Domain\Features;

use DomainException;

final class FeatureRejected extends DomainException
{
    /** @param array<string, FeatureProblem> $problems Por el nombre del dato en FeatureDetails. */
    public function __construct(public readonly array $problems)
    {
        parent::__construct('La feature no se puede guardar: '.implode(', ', array_keys($problems)).'.');
    }
}
