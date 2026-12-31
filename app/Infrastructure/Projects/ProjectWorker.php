<?php

declare(strict_types=1);

namespace App\Infrastructure\Projects;

use App\Domain\Projects\ProjectPermission;
use App\Infrastructure\Access\Area;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Features\Feature;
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

    /**
     * Una de su proyecto. La de otro se rechaza como si se hubiera pedido en él: 403 sin ese permiso, y si lo tiene, no es
     * de este. Se toma para que no desaparezca antes de guardar, y mientras tanto se le puede cambiar el nombre.
     */
    public function feature(Person $person, Project $project, int $id, ProjectPermission $permission): Feature
    {
        $feature = Feature::query()->where('organization_id', $project->organization_id)->lock('for key share')->findOrFail($id);

        if ($feature->project_id !== $project->id) {
            $this->project($person, $feature->project_id, $permission);

            throw (new ModelNotFoundException)->setModel(Feature::class, [$id]);
        }

        return $feature;
    }

    /** El área que se sugiere, si se sugiere alguna, tomada igual que la feature. La de otra organización no existe en esta: 404. */
    public function area(Project $project, ?int $id): ?Area
    {
        return $id === null ? null : Area::query()->where('organization_id', $project->organization_id)->lock('for key share')->findOrFail($id);
    }

    private function denied(): AuthorizationException
    {
        return new AuthorizationException('No tienes permiso para hacer esto.');
    }
}
