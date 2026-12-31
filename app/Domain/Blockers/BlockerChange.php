<?php

declare(strict_types=1);

namespace App\Domain\Blockers;

/** Algo que ha cambiado al corregir un bloqueo, con lo que ponía antes y lo que pone después (RF-08). */
final class BlockerChange
{
    /**
     * @param  string|list<AnswerOption>|null  $before  Una lista, si son las opciones: vacía es con texto libre.
     * @param  string|list<AnswerOption>|null  $after
     */
    public function __construct(
        public readonly BlockerField $field,
        public readonly string|array|null $before,
        public readonly string|array|null $after,
    ) {}
}
