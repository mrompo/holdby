<?php

declare(strict_types=1);

namespace App\Application\Blockers;

use App\Application\Organizations\ChangedMeanwhile;
use App\Domain\Blockers\ActionRejected;
use App\Domain\Blockers\Approval;
use App\Domain\Blockers\ApprovalProblem;
use App\Domain\Blockers\ApprovalRejected;
use App\Domain\Blockers\BlockerAction;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Blockers\Blocker;
use App\Infrastructure\Blockers\BlockerHistory;
use App\Infrastructure\Features\Feature;
use App\Infrastructure\Projects\ProjectWorker;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/** Aprueba un bloqueo, que queda esperando a la persona elegida, y lo apunta en su historial (RF-06). */
final class ApproveBlocker
{
    public function __construct(private readonly ProjectWorker $worker, private readonly BlockerHistory $history) {}

    /**
     * @param  int  $seenVersion  La del bloqueo que leyó quien lo aprueba.
     * @param  string  $seenFeature  Cómo se llamaba entonces su feature, que se hará pública.
     *
     * @throws ActionRejected si ya no está por aprobar
     * @throws ApprovalRejected si esa persona no es de esa área o no tiene la cuenta activada
     * @throws ChangedMeanwhile si el bloqueo o el nombre de su feature han cambiado desde que los leyó
     */
    public function handle(Person $actor, int $blockerId, int $seenVersion, string $seenFeature, Approval $approval): void
    {
        DB::transaction(function () use ($actor, $blockerId, $seenVersion, $seenFeature, $approval): void {
            [$person, $assignee] = $this->worker->lockWith($actor, $approval->personId);
            $blocker = Blocker::query()->where('organization_id', $person->organization_id)->lock('for no key update')->findOrFail($blockerId);
            $project = $this->worker->project($person, $blocker->project_id, BlockerAction::Approve->requires(byCreator: $blocker->created_by_id === $person->id));

            // Si lo último es esta misma aprobación, es el mismo envío otra vez: ya está hecho.
            if ($this->history->last($blocker)?->isApprovalBy($person, $approval) === true) {
                return;
            }

            $status = BlockerAction::Approve->appliedTo($blocker->status);
            // Compartida: quien le cambie el nombre a la vez espera a que esto acabe, y otra aprobación no.
            $feature = Feature::query()->where('organization_id', $project->organization_id)->sharedLock()->findOrFail($blocker->feature_id);

            if ($blocker->version !== $seenVersion || $feature->name !== $seenFeature) {
                throw new ChangedMeanwhile;
            }

            $area = $this->worker->area($project, $approval->areaId);
            $problem = match (true) {
                $assignee === null => throw (new ModelNotFoundException)->setModel(Person::class, [$approval->personId]),
                // Con su fila tomada: para cambiar sus áreas o desactivarla hay que esperar a que esto acabe.
                ! $area->people()->whereKey($assignee->id)->exists() => ApprovalProblem::PersonOutsideArea,
                $assignee->activated_at === null => ApprovalProblem::PersonNotActivated,
                default => null,
            };

            if ($problem !== null) {
                throw new ApprovalRejected(['personId' => $problem]);
            }

            $blocker->fill([
                'status' => $status, 'area_id' => $area->id, 'assignee_id' => $assignee->id, 'summary' => $approval->summary, 'deadline' => $approval->deadline,
            ]);
            $blocker->version++;
            $blocker->save();
            $this->history->record($blocker, $person, BlockerAction::Approve);
        });
    }
}
