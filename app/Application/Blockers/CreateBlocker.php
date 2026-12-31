<?php

declare(strict_types=1);

namespace App\Application\Blockers;

use App\Domain\Blockers\BlockerAction;
use App\Domain\Blockers\BlockerProblem;
use App\Domain\Blockers\BlockerRejected;
use App\Domain\Blockers\NewBlocker;
use App\Domain\Projects\ProjectPermission;
use App\Infrastructure\Access\Area;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Blockers\Blocker;
use App\Infrastructure\Blockers\BlockerHistory;
use App\Infrastructure\Database\UniqueIndex;
use App\Infrastructure\Features\Feature;
use App\Infrastructure\Projects\Project;
use App\Infrastructure\Projects\ProjectWorker;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/** Crea un bloqueo, que queda por aprobar, con sus opciones y el primer evento de su historial (RF-05, RF-18). */
final class CreateBlocker
{
    public function __construct(private readonly ProjectWorker $worker, private readonly BlockerHistory $history) {}

    /**
     * @param  string  $submissionId  El identificador del formulario. Si ya se envió, devuelve el bloqueo que creó.
     *
     * @throws BlockerRejected
     */
    public function handle(Person $actor, int $projectId, string $submissionId, NewBlocker $blocker): Blocker
    {
        try {
            return DB::transaction(function () use ($actor, $projectId, $submissionId, $blocker): Blocker {
                $person = $this->worker->lock($actor);
                $project = $this->worker->project($person, $projectId, ProjectPermission::CreateBlockers);
                // El área y la feature se toman para que no desaparezcan antes de guardar. Se les puede cambiar el nombre.
                $feature = $this->feature($person, $project, $blocker->featureId);

                if ($blocker->suggestedAreaId !== null) {
                    // La de otra organización no existe en esta: 404.
                    Area::query()->where('organization_id', $project->organization_id)->lock('for key share')->findOrFail($blocker->suggestedAreaId);
                }

                $created = Blocker::query()->create([
                    'organization_id' => $project->organization_id,
                    'project_id' => $project->id,
                    'feature_id' => $feature->id,
                    'created_by_id' => $person->id,
                    'submission_id' => $submissionId,
                    'status' => BlockerAction::Create->destination(),
                    'stopped' => $blocker->stopped,
                    'decision' => $blocker->decision,
                    'context' => $blocker->context,
                    'consequence' => $blocker->consequence,
                    'answer_type' => $blocker->answerType,
                    'suggested_area_id' => $blocker->suggestedAreaId,
                    'suggested_deadline' => $blocker->suggestedDeadline,
                ]);

                foreach ($blocker->options as $index => $option) {
                    $created->options()->create([
                        'organization_id' => $created->organization_id,
                        'position' => $index + 1,
                        'text' => $option->text,
                        'is_recommended' => $option->recommended,
                    ]);
                }

                $this->history->record($created, $person, BlockerAction::Create);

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

            return $this->sent($actor, $submissionId) ?? throw (new ModelNotFoundException)->setModel(Blocker::class);
        }
    }

    /** El bloqueo que ya creó ese envío, si es de esa persona. */
    public function sent(Person $actor, string $submissionId): ?Blocker
    {
        return Blocker::query()
            ->where('organization_id', $actor->organization_id)
            ->where('created_by_id', $actor->id)
            ->where('submission_id', $submissionId)
            ->first();
    }

    /** Una de su proyecto. La de otro se rechaza como si se hubiera pedido en él: 403 sin rol, y si lo tiene, no es de este. */
    private function feature(Person $person, Project $project, int $id): Feature
    {
        $feature = Feature::query()->where('organization_id', $project->organization_id)->lock('for key share')->findOrFail($id);

        if ($feature->project_id !== $project->id) {
            $this->worker->project($person, $feature->project_id, ProjectPermission::CreateBlockers);

            throw (new ModelNotFoundException)->setModel(Feature::class, [$id]);
        }

        return $feature;
    }
}
