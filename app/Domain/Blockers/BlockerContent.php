<?php

declare(strict_types=1);

namespace App\Domain\Blockers;

/**
 * Lo que dice un bloqueo, tal como se lee: la feature y el área, por su nombre, que es lo que consta en el
 * historial aunque después cambie. Solo sirve para comparar: si se puede guardar lo dice NewBlocker.
 */
final class BlockerContent
{
    /**
     * @param  list<AnswerOption>  $options  Vacía si se responde con texto.
     * @param  string|null  $suggestedDeadline  El día, como «2026-03-09».
     */
    public function __construct(
        public readonly string $feature,
        public readonly string $stopped,
        public readonly string $decision,
        public readonly string $context,
        public readonly string $consequence,
        public readonly array $options,
        public readonly ?string $suggestedArea,
        public readonly ?string $suggestedDeadline,
    ) {}

    /** @return list<BlockerChange> Lo que cambia al pasar de esto a lo otro. */
    public function changesTo(self $after): array
    {
        $changes = [];

        foreach (BlockerField::cases() as $field) {
            if (self::comparable($this->of($field)) !== self::comparable($after->of($field))) {
                $changes[] = new BlockerChange($field, $this->of($field), $after->of($field));
            }
        }

        return $changes;
    }

    /**
     * Dos opciones iguales son objetos distintos, así que se comparan por lo que dicen. Con «==» no valdría:
     * «10» y «10.0» serían lo mismo.
     *
     * @param  string|list<AnswerOption>|null  $value
     * @return string|list<array{string, bool}>|null
     */
    private static function comparable(string|array|null $value): string|array|null
    {
        return is_array($value) ? array_map(fn (AnswerOption $option): array => [$option->text, $option->recommended], $value) : $value;
    }

    /** @return string|list<AnswerOption>|null */
    private function of(BlockerField $field): string|array|null
    {
        return match ($field) {
            BlockerField::Feature => $this->feature,
            BlockerField::Stopped => $this->stopped,
            BlockerField::Decision => $this->decision,
            BlockerField::Context => $this->context,
            BlockerField::Consequence => $this->consequence,
            BlockerField::Options => $this->options,
            BlockerField::SuggestedArea => $this->suggestedArea,
            BlockerField::SuggestedDeadline => $this->suggestedDeadline,
        };
    }
}
