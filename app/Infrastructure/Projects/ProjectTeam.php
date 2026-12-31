<?php

declare(strict_types=1);

namespace App\Infrastructure\Projects;

use App\Domain\Projects\ProjectRole;
use App\Infrastructure\Access\Person;
use Illuminate\Database\UniqueConstraintViolationException;

/** Quién está en cada proyecto y con qué rol. Se escribe con la persona ya bloqueada. */
final class ProjectTeam
{
    /**
     * @throws UniqueConstraintViolationException si ya tiene un rol en él, o ya hay líder o suplente
     */
    public function give(Project $project, Person $person, ProjectRole $role): void
    {
        // Todo se dice aquí: la librería no sabe en qué proyecto ni en qué organización está la fila.
        $person->roles()->attach(
            $person->getRoleClass()::findByName($role->value),
            ['project_id' => $project->id, 'organization_id' => $project->organization_id],
        );
        $person->unsetRelation('roles');
    }
}
