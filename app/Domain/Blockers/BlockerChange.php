<?php

declare(strict_types=1);

namespace App\Domain\Blockers;

use App\Domain\Writing\Text;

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

    /**
     * Si en un texto, o en los de las opciones, solo cambian espacios, saltos de línea o caracteres que por sí solos no se
     * ven. Hay que decirlo, porque lo de antes y lo de después pueden parecer iguales. La feature, el área y la fecha se eligen.
     */
    public function isUnseen(): bool
    {
        [$before, $after] = [$this->before, $this->after];

        return match ($this->field) {
            BlockerField::Stopped, BlockerField::Decision, BlockerField::Context, BlockerField::Consequence => is_string($before) && is_string($after) && Text::looksLike($before, $after),
            BlockerField::Options => is_array($before) && is_array($after) && count($before) === count($after)
                && array_all($before, fn (AnswerOption $option, int $index): bool => $option->recommended === $after[$index]->recommended && Text::looksLike($option->text, $after[$index]->text)),
            BlockerField::Feature, BlockerField::SuggestedArea, BlockerField::SuggestedDeadline => false,
        };
    }
}
