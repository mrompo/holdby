<?php

declare(strict_types=1);

namespace App\Domain\Projects;

/**
 * Los roles iniciales. Sirven para dar a alguien su sitio en un proyecto: para saber qué puede hacer se
 * pregunta por el permiso, nunca por el rol (ADR 0010).
 */
enum ProjectRole: string
{
    case Leader = 'leader';
    case Deputy = 'deputy';
    case Member = 'member';

    /** Cómo se llama en las pantallas. */
    public function label(): string
    {
        return match ($this) {
            self::Leader => 'Líder',
            self::Deputy => 'Suplente',
            self::Member => 'Miembro',
        };
    }
}
