<?php

declare(strict_types=1);

namespace App\Infrastructure\Projects;

use App\Domain\Projects\ProjectPermission;
use App\Infrastructure\Access\Person;

/**
 * El único sitio en el que se indica el proyecto a la librería, así que cualquier permiso se comprueba
 * aquí. Fuera no hay ninguno indicado, y sin proyecto nadie tiene ningún permiso (ADR 0010).
 */
final class ProjectPermissions
{
    public function allows(Person $person, Project $project, ProjectPermission $permission): bool
    {
        // Al desactivarla sale de sus proyectos. Si algo le dejara un rol, aquí tampoco valdría.
        if ($person->deactivated_at !== null) {
            return false;
        }

        try {
            setPermissionsTeamId($project->id);
            $this->forgetLoadedRoles($person);

            return $person->hasPermissionTo($permission->value);
        } finally {
            setPermissionsTeamId(null);
            $this->forgetLoadedRoles($person);
        }
    }

    /** La librería guarda los roles en el objeto de la persona, sin decir de qué proyecto son. */
    private function forgetLoadedRoles(Person $person): void
    {
        $person->unsetRelation('roles')->unsetRelation('permissions');
    }
}
