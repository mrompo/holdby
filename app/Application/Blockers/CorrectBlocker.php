<?php

declare(strict_types=1);

namespace App\Application\Blockers;

use App\Application\Organizations\ChangedMeanwhile;
use App\Domain\Blockers\ActionRejected;
use App\Domain\Blockers\BlockerAction;
use App\Domain\Blockers\BlockerChange;
use App\Domain\Blockers\BlockerProblem;
use App\Domain\Blockers\BlockerRejected;
use App\Domain\Blockers\NewBlocker;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Blockers\Blocker;
use App\Infrastructure\Blockers\BlockerHistory;
use App\Infrastructure\Database\UniqueIndex;
use App\Infrastructure\Projects\ProjectWorker;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/** Corrige un bloqueo, que queda por aprobar, y apunta en su historial qué ha cambiado (RF-08). */
final class CorrectBlocker
{
    public function __construct(private readonly ProjectWorker $worker, private readonly BlockerHistory $history) {}

    /**
     * @param  int  $seenVersion  La del bloqueo que se leyó al empezar a corregirlo.
     *
     * @throws ActionRejected si ya no está en un estado que se pueda corregir
     * @throws ChangedMeanwhile si otra persona lo ha cambiado después de esa versión
     * @throws NothingToCorrect
     * @throws BlockerRejected
     */
    public function handle(Person $actor, int $blockerId, int $seenVersion, NewBlocker $written): void
    {
        try {
            DB::transaction(function () use ($actor, $blockerId, $seenVersion, $written): void {
                $person = $this->worker->lock($actor);
                // Sin pedir su clave: así no espera a quien solo la nombra, como un evento de su historial.
                $blocker = Blocker::query()->where('organization_id', $person->organization_id)->lock('for no key update')->findOrFail($blockerId);
                $permission = BlockerAction::Correct->requires(byCreator: $blocker->created_by_id === $person->id);
                $project = $this->worker->project($person, $blocker->project_id, $permission);
                $status = BlockerAction::Correct->appliedTo($blocker->status);
                $feature = $this->worker->feature($person, $project, $written->featureId, $permission);
                $area = $this->worker->area($project, $written->suggestedAreaId);

                $before = $blocker->content();
                // Si sigue en la misma feature o área, su nombre no cuenta como un cambio aunque se corrija a la vez.
                $changes = $before->changesTo($written->content(
                    $feature->id === $blocker->feature_id ? $before->feature : $feature->name,
                    $area?->id === $blocker->suggested_area_id ? $before->suggestedArea : $area?->name,
                ));

                if ($blocker->version !== $seenVersion) {
                    // Si lo último es suyo y ya dice esto, es la misma corrección, enviada otra vez: no hay nada que pisar.
                    if ($changes === [] && $blocker->status === $status && $this->history->last($blocker)?->isCorrectionBy($person)) {
                        return;
                    }

                    throw new ChangedMeanwhile;
                }

                if ($changes === []) {
                    throw new NothingToCorrect;
                }

                $blocker->fill([...Blocker::columns($written), 'status' => $status]);
                $blocker->version++;

                if (array_any($changes, fn (BlockerChange $change): bool => $change->field->isText())) {
                    $blocker->text_version++;
                }

                $blocker->save();
                $blocker->replaceOptions($written->options);
                $this->history->record($blocker, $person, BlockerAction::Correct, $changes);
            });
        } catch (UniqueConstraintViolationException $exception) {
            // PostgreSQL ve iguales algunas letras que PHP distingue, como «İ» e «i».
            throw UniqueIndex::broke($exception, 'blocker_options_text_unique')
                ? new BlockerRejected(['options' => BlockerProblem::RepeatedOptions])
                : $exception;
        }
    }
}
