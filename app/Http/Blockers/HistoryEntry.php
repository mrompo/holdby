<?php

declare(strict_types=1);

namespace App\Http\Blockers;

use App\Domain\Blockers\AnswerOption;
use App\Domain\Blockers\BlockerAction;
use App\Domain\Blockers\BlockerChange;
use App\Domain\Blockers\BlockerField;
use App\Http\LocalTime;
use App\Infrastructure\Blockers\BlockerEvent;
use DateTimeImmutable;

/** Un paso del historial de un bloqueo, como se lee en su página (RF-18). */
final class HistoryEntry
{
    /** @param list<array{label: string, before: string, after: string, unseen: bool}> $changes */
    private function __construct(public readonly string $what, public readonly string $when, public readonly array $changes, public readonly ?string $reason) {}

    /**
     * @param  iterable<BlockerEvent>  $events
     * @return list<self> Lo que se le hizo después de una versión y hasta otra.
     */
    public static function between(iterable $events, int $seen, int $until): array
    {
        $entries = [];

        foreach ($events as $event) {
            if ($event->version > $seen && $event->version <= $until) {
                $entries[] = self::of($event);
            }
        }

        return $entries;
    }

    public static function of(BlockerEvent $event): self
    {
        $name = $event->actor->name;

        return new self(
            match ($event->action) {
                BlockerAction::Create => "{$name} lo creó y quedó por aprobar",
                BlockerAction::Correct => "{$name} lo corrigió y quedó por aprobar",
                // La fecha límite no va al final: detrás se escribe cuándo pasó.
                BlockerAction::Approve => "{$name} lo aprobó, con fecha límite del ".self::day($event).", y quedó esperando a {$event->assignee?->name}, de {$event->area?->name}",
                BlockerAction::Return => "{$name} lo devolvió",
                BlockerAction::Discard => "{$name} lo descartó",
            },
            LocalTime::dateTime($event->occurred_at),
            array_map(fn (BlockerChange $change): array => [
                'label' => $change->field->label(),
                'before' => self::read($change->field, $change->before),
                'after' => self::read($change->field, $change->after),
                'unseen' => $change->isUnseen(),
            ], $event->corrections()),
            $event->reason,
        );
    }

    private static function day(BlockerEvent $event): string
    {
        return $event->deadline === null ? '' : LocalTime::day($event->deadline);
    }

    /** @param string|list<AnswerOption>|null $value */
    private static function read(BlockerField $field, string|array|null $value): string
    {
        return match (true) {
            $value === null => 'Ninguna',
            $value === [] => 'Con texto libre',
            is_array($value) => implode("\n", array_map(
                fn (AnswerOption $option, int $index): string => ($index + 1).". {$option->text}".($option->recommended ? ' (recomendada)' : ''),
                $value,
                array_keys($value),
            )),
            $field === BlockerField::SuggestedDeadline => LocalTime::day(new DateTimeImmutable($value)),
            default => $value,
        };
    }
}
