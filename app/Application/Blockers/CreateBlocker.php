<?php

declare(strict_types=1);

namespace App\Application\Blockers;

use App\Application\Organizations\ChangedMeanwhile;
use App\Domain\Blockers\Approval;
use App\Domain\Blockers\ApprovalRejected;
use App\Domain\Blockers\BlockerAction;
use App\Domain\Blockers\BlockerProblem;
use App\Domain\Blockers\BlockerRejected;
use App\Domain\Blockers\NewBlocker;
use App\Domain\Projects\ProjectPermission;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Blockers\Blocker;
use App\Infrastructure\Blockers\BlockerApprovals;
use App\Infrastructure\Blockers\BlockerHistory;
use App\Infrastructure\Database\UniqueIndex;
use App\Infrastructure\Projects\ProjectWorker;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/** Crea un bloqueo con sus opciones y su historial (RF-05, RF-18). Queda por aprobar o, si quien lo crea lo aprueba a la vez, esperando (RF-06). */
final class CreateBlocker
{
    public function __construct(
        private readonly ProjectWorker $worker,
        private readonly BlockerHistory $history,
        private readonly FindSentBlocker $sent,
        private readonly BlockerApprovals $approvals,
    ) {}

    /**
     * @param  string  $submissionId  El identificador del formulario. Si ya se envió, devuelve el bloqueo que creó.
     * @param  Approval|null  $approval  Si quien lo crea lo aprueba a la vez. O se guardan las dos cosas o ninguna.
     * @param  string  $seenFeature  Cómo se llamaba la feature al leerlo. Solo cuenta si se aprueba.
     *
     * @throws BlockerRejected
     * @throws ApprovalRejected si esa persona no es de esa área o no tiene la cuenta activada
     * @throws ChangedMeanwhile si se aprueba y el nombre de la feature ha cambiado
     */
    public function handle(Person $actor, int $projectId, string $submissionId, NewBlocker $blocker, ?Approval $approval = null, string $seenFeature = ''): Blocker
    {
        try {
            return DB::transaction(function () use ($actor, $projectId, $submissionId, $blocker, $approval, $seenFeature): Blocker {
                [$person, $assignee] = $this->worker->lockWith($actor, $approval?->personId);
                $project = $this->worker->project($person, $projectId, ProjectPermission::CreateBlockers);

                if ($approval !== null) {
                    $this->worker->project($person, $projectId, BlockerAction::Approve->requires(byCreator: true));
                }

                $feature = $this->worker->feature($person, $project, $blocker->featureId, ProjectPermission::CreateBlockers, keepName: $approval !== null);

                if ($approval !== null && $feature->name !== $seenFeature) {
                    throw new ChangedMeanwhile;
                }

                $this->worker->area($project, $blocker->suggestedAreaId);

                $created = Blocker::query()->create([
                    ...Blocker::columns($blocker),
                    'organization_id' => $project->organization_id,
                    'project_id' => $project->id,
                    'created_by_id' => $person->id,
                    'submission_id' => $submissionId,
                    'status' => BlockerAction::Create->destination(),
                ]);
                $created->replaceOptions($blocker->options);
                $this->history->record($created, $person, BlockerAction::Create);

                if ($approval !== null) {
                    $this->approvals->grant($person, $assignee, $project, $created, $approval);
                }

                return $created;
            });
        } catch (UniqueConstraintViolationException $exception) {
            // PostgreSQL ve iguales algunas letras que PHP distingue, como «İ» e «i».
            if (UniqueIndex::broke($exception, 'blocker_options_text_unique')) {
                throw new BlockerRejected(['options' => BlockerProblem::RepeatedOptions]);
            }

            if (! UniqueIndex::broke($exception, 'blockers_submission_id_unique')) {
                throw $exception;
            }

            return $this->sent->handle($actor, $submissionId) ?? throw (new ModelNotFoundException)->setModel(Blocker::class);
        }
    }
}
