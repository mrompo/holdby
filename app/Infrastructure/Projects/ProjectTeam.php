<?php

declare(strict_types=1);

namespace App\Infrastructure\Projects;

use App\Domain\Projects\ProjectRole;
use App\Domain\Projects\Team;
use App\Infrastructure\Access\LockedPeople;
use App\Infrastructure\Access\Person;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use UnexpectedValueException;

/**
 * Quién está en cada proyecto y con qué rol. Se escribe con las personas ya bloqueadas.
 *
 * Lee y quita sobre la tabla, siempre con el proyecto: la librería filtra por el que tenga indicado, y sin
 * ninguno no quita nada ni avisa (ADR 0010). Para saber qué puede hacer alguien está ProjectPermissions.
 */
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

    /** Pasa de un equipo a otro. Quita antes de dar: la base de datos no admite dos líderes ni por un momento. */
    public function change(Project $project, Team $from, Team $to, LockedPeople $people): void
    {
        $before = $from->assignments();
        $after = $to->assignments();
        $leaving = array_keys(array_filter($before, fn (ProjectRole $role, int $id): bool => ($after[$id] ?? null) !== $role, ARRAY_FILTER_USE_BOTH));
        $arriving = array_filter($after, fn (ProjectRole $role, int $id): bool => ($before[$id] ?? null) !== $role, ARRAY_FILTER_USE_BOTH);

        $this->rows()->where('model_has_roles.project_id', $project->id)->whereIn('model_has_roles.model_id', $leaving)->delete();

        foreach ($arriving as $personId => $role) {
            $this->give($project, $people->get($personId), $role);
        }
    }

    public function of(Project $project): Team
    {
        $leader = $deputy = null;
        $members = [];

        foreach ($this->members([$project->id])[$project->id] ?? [] as $member) {
            match ($member->role) {
                ProjectRole::Leader => $leader = $member->personId,
                ProjectRole::Deputy => $deputy = $member->personId,
                ProjectRole::Member => $members[] = $member->personId,
            };
        }

        return new Team($leader ?? throw new UnexpectedValueException("El proyecto {$project->id} no tiene líder."), $deputy, $members);
    }

    /**
     * Quién está en cada proyecto, por su nombre, con una sola consulta.
     *
     * @param  list<int>  $projectIds
     * @return array<int, list<ProjectMember>> Por el identificador del proyecto.
     */
    public function members(array $projectIds): array
    {
        $members = [];
        $found = $this->rows()
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->join('people', 'people.id', '=', 'model_has_roles.model_id')
            ->whereIn('model_has_roles.project_id', $projectIds)
            ->orderBy('people.name')
            ->orderBy('people.id')
            ->select(['model_has_roles.project_id', 'people.id', 'people.name', 'people.activated_at', 'roles.name as role'])
            ->get();

        /** @var object{project_id: int, id: int, name: string, activated_at: string|null, role: string} $row */
        foreach ($found as $row) {
            $members[$row->project_id][] = new ProjectMember($row->id, $row->name, ProjectRole::from($row->role), $row->activated_at !== null);
        }

        return $members;
    }

    /** @return list<OwnProject> Los proyectos en los que está, por su nombre, con una sola consulta. */
    public function projectsOf(Person $person): array
    {
        $found = $this->rows()
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->join('projects', 'projects.id', '=', 'model_has_roles.project_id')
            ->where('projects.organization_id', $person->organization_id)
            ->where('model_has_roles.model_id', $person->id)
            ->orderBy('projects.name')
            ->select(['projects.id', 'projects.name', 'roles.name as role'])
            ->get();
        $projects = [];

        /** @var object{id: int, name: string, role: string} $row */
        foreach ($found as $row) {
            $projects[] = new OwnProject($row->id, $row->name, ProjectRole::from($row->role));
        }

        return $projects;
    }

    /** @return Collection<int, Project> Los que lidera, por su nombre. */
    public function ledBy(Person $person): Collection
    {
        return Project::query()
            ->whereIn('id', $this->rows()
                ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
                ->where('model_has_roles.model_id', $person->id)
                ->where('roles.name', ProjectRole::Leader->value)
                ->select('model_has_roles.project_id'))
            ->orderBy('name')
            ->get();
    }

    /** La saca de todos sus proyectos. */
    public function removeFromAll(Person $person): void
    {
        $this->rows()->where('model_has_roles.model_id', $person->id)->delete();
        $person->unsetRelation('roles');
    }

    private function rows(): Builder
    {
        return DB::table('model_has_roles')->where('model_has_roles.model_type', (new Person)->getMorphClass());
    }
}
