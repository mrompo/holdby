<?php

declare(strict_types=1);

namespace App\Domain\Blockers;

/** Los estados de un bloqueo en el MVP (ADR 0012). La base de datos admite estos mismos valores. */
enum BlockerStatus: string
{
    case PendingApproval = 'pending_approval';
    case Returned = 'returned';
    case Waiting = 'waiting';
    case Objected = 'objected';
    case PendingReview = 'pending_review';
    case Unresolved = 'unresolved';
    case Resolved = 'resolved';
    case Discarded = 'discarded';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PendingApproval => 'Por aprobar',
            self::Returned => 'Devuelto',
            self::Waiting => 'Esperando',
            self::Objected => 'Con objeción',
            self::PendingReview => 'Por revisar',
            self::Unresolved => 'Sin resolver',
            self::Resolved => 'Resuelto',
            self::Discarded => 'Descartado',
            self::Cancelled => 'Cancelado',
        };
    }
}
