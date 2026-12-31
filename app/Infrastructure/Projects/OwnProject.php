<?php

declare(strict_types=1);

namespace App\Infrastructure\Projects;

use App\Domain\Projects\ProjectRole;

/** Un proyecto en el que está una persona, con su rol en él. */
final class OwnProject
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly ProjectRole $role,
    ) {}
}
