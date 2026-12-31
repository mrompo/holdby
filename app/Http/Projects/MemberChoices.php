<?php

declare(strict_types=1);

namespace App\Http\Projects;

use App\Infrastructure\Access\Person;
use App\Infrastructure\Projects\Project;
use App\Infrastructure\Projects\ProjectMember;

/**
 * A quién se puede añadir a un proyecto desde su página: con la cuenta activada y sin estar ya en él. De cada
 * persona se ven su nombre y sus áreas, nada más: ni su correo ni quién está sin activar (RF-01).
 */
final class MemberChoices
{
    /**
     * @param  list<ProjectMember>  $members  Quien ya está.
     * @return array<int, string> Cómo se nombra a cada una, por su identificador.
     */
    public static function for(Project $project, array $members): array
    {
        $people = Person::query()
            ->with('areas')
            ->where('organization_id', $project->organization_id)
            ->whereNotNull('activated_at')
            ->whereNotIn('id', array_map(fn (ProjectMember $member): int => $member->personId, $members))
            ->orderBy('name')
            ->orderBy('id')
            ->get();
        $choices = [];

        foreach ($people as $person) {
            $areas = $person->areas->pluck('name')->implode(', ');
            $choices[$person->id] = "{$person->name} (".($areas === '' ? 'sin área' : $areas).')';
        }

        return $choices;
    }
}
