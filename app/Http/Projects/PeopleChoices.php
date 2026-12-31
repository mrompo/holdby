<?php

declare(strict_types=1);

namespace App\Http\Projects;

use App\Infrastructure\Access\Person;

/** Las personas que se pueden elegir para un proyecto: las de la organización, salvo las desactivadas. */
final class PeopleChoices
{
    /** @return array<int, string> Cómo se nombra a cada una, por su identificador. */
    public static function in(?int $organizationId): array
    {
        $people = Person::query()
            ->where('organization_id', $organizationId)
            ->whereNull('deactivated_at')
            ->orderBy('name')
            ->orderBy('id')
            ->get();
        $repeated = $people->countBy('name');
        $choices = [];

        foreach ($people as $person) {
            $choices[$person->id] = $person->name
                .($repeated[$person->name] > 1 ? ", {$person->email}" : '')
                .($person->activated_at === null ? ' (sin activar)' : '');
        }

        return $choices;
    }
}
