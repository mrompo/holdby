<?php

declare(strict_types=1);

namespace App\Application\Blockers;

use App\Infrastructure\Access\Person;
use App\Infrastructure\Blockers\Blocker;
use App\Infrastructure\Blockers\BlockerEvent;
use App\Infrastructure\Blockers\BlockerHistory;

/** Busca la corrección que esa persona ya guardó después de la versión que leyó, si es lo último que se ha hecho (RF-08). */
final class FindSentCorrection
{
    public function __construct(private readonly BlockerHistory $history) {}

    public function handle(Person $actor, int $blockerId, int $seenVersion): ?BlockerEvent
    {
        $blocker = Blocker::query()->where('organization_id', $actor->organization_id)->where('version', '>', $seenVersion)->find($blockerId);
        $last = $blocker === null ? null : $this->history->last($blocker);

        return $last?->isCorrectionBy($actor) ? $last : null;
    }
}
