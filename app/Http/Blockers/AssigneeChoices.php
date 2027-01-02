<?php

declare(strict_types=1);

namespace App\Http\Blockers;

use App\Domain\Writing\Text;
use App\Infrastructure\Access\Area;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Projects\Project;

/**
 * A quién se puede preguntar en un área (RF-06). Quien no ha activado su cuenta se ve, pero no se puede elegir. El
 * correo solo sale si otra persona del área se lee igual.
 */
final class AssigneeChoices
{
    /**
     * @param  array<int, string>  $people  Cómo se nombra a cada una, por su identificador.
     * @param  list<int>  $unavailable  Las que están sin activar.
     */
    private function __construct(public readonly array $people, public readonly array $unavailable) {}

    /** Sin área, o con una que no es de la organización del proyecto, no hay nadie. */
    public static function in(Project $project, ?int $areaId): self
    {
        $people = $areaId === null ? null : Area::query()->where('organization_id', $project->organization_id)->find($areaId)?->people()->get();
        $repeated = $people?->countBy(fn (Person $person): string => Text::readAs($person->name));
        $names = [];
        $unavailable = [];

        foreach ($people ?? [] as $person) {
            $names[$person->id] = $person->name.($repeated[Text::readAs($person->name)] > 1 ? ", {$person->email}" : '');

            if ($person->activated_at === null) {
                $names[$person->id] .= ' (Sin activar)';
                $unavailable[] = $person->id;
            }
        }

        return new self($names, $unavailable);
    }
}
