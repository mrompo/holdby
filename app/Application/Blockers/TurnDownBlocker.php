<?php

declare(strict_types=1);

namespace App\Application\Blockers;

use App\Application\Organizations\ChangedMeanwhile;
use App\Domain\Blockers\ActionRejected;
use App\Domain\Blockers\BlockerAction;
use App\Domain\Blockers\Reason;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Blockers\Blocker;
use App\Infrastructure\Blockers\BlockerHistory;
use App\Infrastructure\Projects\ProjectWorker;
use Illuminate\Support\Facades\DB;

/** Devuelve o descarta un bloqueo, con su motivo (RF-07). */
final class TurnDownBlocker
{
    public function __construct(private readonly ProjectWorker $worker, private readonly BlockerHistory $history) {}

    /**
     * @param  int  $seenVersion  La del bloqueo que leyó quien lo decide.
     * @param  BlockerAction::Return|BlockerAction::Discard  $action
     *
     * @throws ActionRejected si ya no está por aprobar
     * @throws ChangedMeanwhile si ha cambiado desde que lo leyó
     */
    public function handle(Person $actor, int $blockerId, int $seenVersion, BlockerAction $action, Reason $reason): void
    {
        DB::transaction(function () use ($actor, $blockerId, $seenVersion, $action, $reason): void {
            $person = $this->worker->lock($actor);
            $blocker = Blocker::query()->where('organization_id', $person->organization_id)->lock('for no key update')->findOrFail($blockerId);
            $this->worker->project($person, $blocker->project_id, $action->requires(byCreator: $blocker->created_by_id === $person->id));

            // Si lo último es esto mismo, es el mismo envío otra vez: ya está hecho.
            if ($this->history->last($blocker)?->isTurnDownBy($person, $action, $reason) === true) {
                return;
            }

            $status = $action->appliedTo($blocker->status);

            if ($blocker->version !== $seenVersion) {
                throw new ChangedMeanwhile;
            }

            $blocker->status = $status;
            $blocker->version++;
            $blocker->save();
            $this->history->record($blocker, $person, $action, reason: $reason);
        });
    }
}
