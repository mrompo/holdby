<?php

declare(strict_types=1);

namespace App\Domain\Blockers;

/** Cada cosa que se puede corregir de un bloqueo, en el orden en que se enseña. El historial guarda su valor. */
enum BlockerField: string
{
    case Feature = 'feature';
    case Stopped = 'stopped';
    case Decision = 'decision';
    case Context = 'context';
    case Consequence = 'consequence';
    case Options = 'options';
    case SuggestedArea = 'suggested_area';
    case SuggestedDeadline = 'suggested_deadline';

    public function label(): string
    {
        return match ($this) {
            self::Feature => 'Feature',
            self::Stopped => 'Qué está parado',
            self::Decision => 'Qué hay que decidir',
            self::Context => 'Qué necesita saber quien responde',
            self::Consequence => 'Qué pasa si no llega',
            self::Options => 'Cómo se responde',
            self::SuggestedArea => 'Área sugerida',
            self::SuggestedDeadline => 'Fecha sugerida',
        };
    }

    /** Si lo lee quien responde. Lo sugerido no: es para quien aprueba. */
    public function isText(): bool
    {
        return match ($this) {
            self::Feature, self::Stopped, self::Decision, self::Context, self::Consequence, self::Options => true,
            self::SuggestedArea, self::SuggestedDeadline => false,
        };
    }
}
