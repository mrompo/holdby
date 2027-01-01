<?php

declare(strict_types=1);

namespace App\Infrastructure\Blockers;

use App\Domain\Blockers\BlockerAction;
use App\Domain\Blockers\BlockerChange;
use App\Domain\Blockers\Reason;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Time\Clock;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/** El historial de cada bloqueo (RF-18). Se apunta en la misma transacción que el cambio: o los dos, o ninguno. */
final class BlockerHistory
{
    public function __construct(private readonly Clock $clock) {}

    /**
     * @param  list<BlockerChange>  $changes  Lo que ha cambiado, si es una corrección.
     * @param  Reason|null  $reason  Por qué, si se devuelve o se descarta.
     */
    public function record(Blocker $blocker, Person $actor, BlockerAction $action, array $changes = [], ?Reason $reason = null): void
    {
        BlockerEvent::query()->create([
            'organization_id' => $blocker->organization_id,
            'blocker_id' => $blocker->id,
            'actor_id' => $actor->id,
            'action' => $action,
            'version' => $blocker->version,
            'what_changed' => BlockerEvent::stored($changes),
            'reason' => $reason?->text,
            // Después se podrá cambiar a quién se espera y hasta cuándo: aquí queda lo que se aprobó.
            ...$action === BlockerAction::Approve ? $blocker->only(['area_id', 'assignee_id', 'summary', 'deadline']) : [],
            'occurred_at' => $this->clock->now(),
        ]);
    }

    /** Lo último que se le ha hecho. */
    public function last(Blocker $blocker): ?BlockerEvent
    {
        return $this->events($blocker)->orderByDesc('id')->first();
    }

    /** @return Collection<int, BlockerEvent> Por orden de apunte, con quien hizo cada cosa. */
    public function of(Blocker $blocker): Collection
    {
        return $this->events($blocker)->with(['actor', 'area', 'assignee'])->orderBy('id')->get();
    }

    /** @return Builder<BlockerEvent> */
    private function events(Blocker $blocker): Builder
    {
        return BlockerEvent::query()->where('organization_id', $blocker->organization_id)->where('blocker_id', $blocker->id);
    }
}
