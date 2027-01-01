<?php

declare(strict_types=1);

namespace App\Infrastructure\Projects;

use App\Domain\Projects\ProjectPermission;
use App\Infrastructure\Access\Person;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/** Quien trabaja en un proyecto, comprobado dentro de la transacción que guarda lo que hace. */
final class ProjectWorker
{
    public function __construct(private readonly ProjectPermissions $permissions) {}

    /**
     * Toma su fila hasta que acabe la transacción: cambiar el equipo y desactivar una cuenta la necesitan
     * entera, así que quien sale del proyecto a la vez no llega a hacer nada en él. Compartida, para que dos
     * envíos de la misma persona no se esperen aquí.
     *
     * $actor es la cuenta tal como se autenticó la petición. Si su contraseña ha cambiado desde entonces, lo
     * que se pidió con la anterior no se aplica.
     *
     * @throws AuthorizationException
     */
    public function lock(Person $actor): Person
    {
        $person = Person::query()->whereKey($actor->id)->sharedLock()->first();

        if ($person === null || $person->activated_at === null || $person->password !== $actor->password) {
            throw $this->denied();
        }

        return $person;
    }

    /**
     * @throws AuthorizationException si no tiene ese permiso en él
     * @throws ModelNotFoundException si es de otra organización: 404
     */
    public function project(Person $person, int $projectId, ProjectPermission $permission): Project
    {
        $project = Project::query()->where('organization_id', $person->organization_id)->findOrFail($projectId);

        return $this->permissions->allows($person, $project, $permission) ? $project : throw $this->denied();
    }

    private function denied(): AuthorizationException
    {
        return new AuthorizationException('No tienes permiso para hacer esto.');
    }
}
