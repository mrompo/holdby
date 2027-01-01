<?php

declare(strict_types=1);

namespace App\Application\Projects;

use App\Infrastructure\Projects\Project;
use Illuminate\Support\Str;

/** El nombre de un proyecto, que nunca está vacío ni pasa del máximo, venga de donde venga (RF-01). */
final class ProjectName
{
    public readonly string $value;

    /**
     * @throws NameRequired
     * @throws NameTooLong
     */
    public function __construct(string $name)
    {
        $this->value = Str::trim($name);

        if ($this->value === '') {
            throw new NameRequired;
        }

        if (mb_strlen($this->value) > Project::NAME_MAX_LENGTH) {
            throw new NameTooLong;
        }
    }
}
