<?php

declare(strict_types=1);

namespace App\Http\Projects;

use App\Infrastructure\Access\Person;
use App\Infrastructure\Projects\Project;
use App\Infrastructure\Projects\ProjectMember;
use Normalizer;

/**
 * A quién se puede añadir a un proyecto desde su página: con la cuenta activada y sin estar ya en él. De cada
 * persona se ven su nombre y sus áreas, y su correo solo si otra de las que se ofrecen se lee igual (RF-01).
 * Quien no se ofrece no cuenta: si lo hiciera, un correo delataría que hay alguien sin activar.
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
        $repeated = $people->countBy(fn (Person $person): string => self::asRead(self::label($person)));
        $choices = [];

        foreach ($people as $person) {
            $choices[$person->id] = self::label($person, withEmail: $repeated[self::asRead(self::label($person))] > 1);
        }

        return $choices;
    }

    private static function label(Person $person, bool $withEmail = false): string
    {
        $areas = $person->areas->pluck('name')->implode(', ');

        return $person->name.($withEmail ? ", {$person->email}" : '').' ('.($areas === '' ? 'sin área' : $areas).')';
    }

    /**
     * Para saber si dos opciones parecen la misma: sin mayúsculas, sin lo que no se ve, con un solo espacio entre
     * palabras y con cada tilde en su letra. «Normalizer» llega con Laravel, que lo trae para symfony/string.
     */
    private static function asRead(string $label): string
    {
        // Estos tres dejan un hueco, como un espacio. Los demás de relleno, como U+3164, no se pintan.
        $text = preg_replace(['/[\x{1160}\x{FFA0}\x{2800}]/u', '/[\p{Cf}\p{DI}]+/u', '/[\p{Z}\s]+/u'], [' ', '', ' '], $label) ?? $label;
        // Al final: algo invisible entre una letra y su tilde impediría unirlas.
        $text = Normalizer::normalize($text) ?: $text;

        return mb_strtolower(trim($text));
    }
}
