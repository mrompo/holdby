<?php

declare(strict_types=1);

namespace App\Domain\Blockers;

/**
 * Lo que se le hace a un bloqueo, con los estados de los que parte y al que llega. Lo que no está aquí no se
 * puede hacer (ADR 0012). Cada acción deja un evento con su valor en el historial, y la base de datos admite
 * estos mismos: una acción nueva necesita además una migración.
 */
enum BlockerAction: string
{
    case Create = 'created';

    /** @return list<BlockerStatus> Desde cuáles se puede. Crear no parte de ninguno. */
    public function origins(): array
    {
        return match ($this) {
            self::Create => [],
        };
    }

    public function destination(): BlockerStatus
    {
        return match ($this) {
            self::Create => BlockerStatus::PendingApproval,
        };
    }

    /** Si alguna acción lleva de un estado al otro. No dice si se cumplen sus condiciones. */
    public static function leads(BlockerStatus $from, BlockerStatus $to): bool
    {
        return array_any(
            self::cases(),
            fn (self $action): bool => $action->destination() === $to && in_array($from, $action->origins(), true),
        );
    }
}
