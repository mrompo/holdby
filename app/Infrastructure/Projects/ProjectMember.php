<?php

declare(strict_types=1);

namespace App\Infrastructure\Projects;

use App\Domain\Projects\ProjectRole;

/** Una persona de un proyecto, para enseñarla. Sin su correo: quien está en el proyecto no lo ve. */
final class ProjectMember
{
    public function __construct(
        public readonly int $personId,
        public readonly string $name,
        public readonly ProjectRole $role,
        public readonly bool $activated,
    ) {}
}
