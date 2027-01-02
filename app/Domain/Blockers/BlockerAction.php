<?php

declare(strict_types=1);

namespace App\Domain\Blockers;

use App\Domain\Projects\ProjectPermission;

/**
 * Lo que se le hace a un bloqueo, con los estados de los que parte y al que llega. Lo que no está aquí no se
 * puede hacer (ADR 0012). Cada acción deja un evento con su valor en el historial, y la base de datos admite
 * estos mismos: una acción nueva necesita además una migración.
 */
enum BlockerAction: string
{
    case Create = 'created';
    case Correct = 'corrected';
    case Approve = 'approved';
    case Return = 'returned';
    case Discard = 'discarded';

    /** @return list<BlockerStatus> Desde cuáles se puede. Crear no parte de ninguno. */
    public function origins(): array
    {
        return match ($this) {
            self::Create => [],
            self::Correct => [BlockerStatus::PendingApproval, BlockerStatus::Returned],
            self::Approve, self::Return, self::Discard => [BlockerStatus::PendingApproval],
        };
    }

    public function destination(): BlockerStatus
    {
        return match ($this) {
            self::Create, self::Correct => BlockerStatus::PendingApproval,
            self::Approve => BlockerStatus::Waiting,
            self::Return => BlockerStatus::Returned,
            self::Discard => BlockerStatus::Discarded,
        };
    }

    /**
     * El estado en que queda un bloqueo que está en ese otro.
     *
     * @throws ActionRejected si desde ahí no se puede
     */
    public function appliedTo(BlockerStatus $status): BlockerStatus
    {
        return in_array($status, $this->origins(), true) ? $this->destination() : throw new ActionRejected($this, $status);
    }

    /**
     * El permiso que hace falta en su proyecto, en ese momento (RF-02). Haberlo creado no basta: quien ya no
     * está en el proyecto no lo toca.
     */
    public function requires(bool $byCreator): ProjectPermission
    {
        return match ($this) {
            self::Create => ProjectPermission::CreateBlockers,
            self::Correct => $byCreator ? ProjectPermission::CreateBlockers : ProjectPermission::ApproveBlockers,
            self::Approve, self::Return, self::Discard => ProjectPermission::ApproveBlockers,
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
