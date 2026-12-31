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
     * Si en un texto, o en los de las opciones, solo cambian espacios, saltos de línea o algo que no se ve. Hay que
     * decirlo, porque lo de antes y lo de después parecen iguales. La feature, el área y la fecha se eligen.
     */
    public function isUnseen(): bool
    {
        return match ($this->field) {
            BlockerField::Stopped, BlockerField::Decision, BlockerField::Context, BlockerField::Consequence, BlockerField::Options => self::seen($this->before) === self::seen($this->after),
            BlockerField::Feature, BlockerField::SuggestedArea, BlockerField::SuggestedDeadline => false,
        };
    }

    /**
     * @param  string|list<AnswerOption>|null  $value
     * @return string|list<array{string, bool}>|null
     */
    private static function seen(string|array|null $value): string|array|null
    {
        return match (true) {
            is_array($value) => array_map(fn (AnswerOption $option): array => [Text::seenAs($option->text), $option->recommended], $value),
            is_string($value) => Text::seenAs($value),
            default => null,
        };
    }
}
