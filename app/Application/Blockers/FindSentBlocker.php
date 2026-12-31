<?php

declare(strict_types=1);

namespace App\Application\Blockers;

use App\Infrastructure\Access\Person;
use App\Infrastructure\Blockers\Blocker;

/** Busca el bloqueo que ya creó un envío del formulario, si es de esa persona (RF-05). */
final class FindSentBlocker
{
    public function handle(Person $actor, string $submissionId): ?Blocker
    {
        return Blocker::query()
            ->where('organization_id', $actor->organization_id)
            ->where('created_by_id', $actor->id)
            ->where('submission_id', $submissionId)
            ->first();
    }
}
