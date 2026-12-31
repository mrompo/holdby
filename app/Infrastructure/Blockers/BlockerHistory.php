<?php

declare(strict_types=1);

namespace App\Infrastructure\Blockers;

use App\Domain\Blockers\BlockerAction;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Time\Clock;
use Illuminate\Database\Eloquent\Collection;

/** El historial de cada bloqueo (RF-18). Se apunta en la misma transacción que el cambio: o los dos, o ninguno. */
final class BlockerHistory
{
    public function __construct(private readonly Clock $clock) {}

    public function record(Blocker $blocker, Person $actor, BlockerAction $action): void
    {
        BlockerEvent::query()->create([
            'organization_id' => $blocker->organization_id,
            'blocker_id' => $blocker->id,
            'actor_id' => $actor->id,
            'action' => $action,
            'occurred_at' => $this->clock->now(),
        ]);
    }

    /** @return Collection<int, BlockerEvent> Por orden de apunte, con quien hizo cada cosa. */
    public function of(Blocker $blocker): Collection
    {
        return BlockerEvent::query()
            ->with('actor')
            ->where('organization_id', $blocker->organization_id)
            ->where('blocker_id', $blocker->id)
            ->orderBy('id')
            ->get();
    }
}
