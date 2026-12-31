<?php

declare(strict_types=1);

namespace App\Application\Projects;

use App\Infrastructure\Projects\Project;
use RuntimeException;

final class NameTooLong extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('El nombre de un proyecto tiene '.Project::NAME_MAX_LENGTH.' caracteres como máximo.');
    }
}
