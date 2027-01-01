<?php

declare(strict_types=1);

namespace App\Infrastructure\Blockers;

use App\Domain\Blockers\ActionRejected;
use App\Domain\Blockers\Approval;
use App\Domain\Blockers\ApprovalProblem;
use App\Domain\Blockers\ApprovalRejected;
use App\Domain\Blockers\BlockerAction;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Projects\Project;
use App\Infrastructure\Projects\ProjectWorker;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Apunta una aprobación, al crear el bloqueo o después: las dos comprueban lo mismo (RF-06). Va dentro de la transacción de
 * quien la pide, que ya ha mirado el permiso, el nombre de la feature y qué texto se leyó.
 */
final class BlockerApprovals
{
    public function __construct(private readonly ProjectWorker $worker, private readonly BlockerHistory $history) {}

    /**
     * @param  Person|null  $assignee  La persona elegida, con su fila tomada: para cambiar sus áreas o desactivarla hay que
     *                                 esperar a que esto acabe. Nada, si no es de la organización.
     *
     * @throws ActionRejected si no está por aprobar
     * @throws ApprovalRejected si esa persona no es de esa área o no tiene la cuenta activada
     */
    public function grant(Person $person, ?Person $assignee, Project $project, Blocker $blocker, Approval $approval): void
    {
        $status = BlockerAction::Approve->appliedTo($blocker->status);
        $area = $this->worker->area($project, $approval->areaId);
        $problem = match (true) {
            $assignee === null => throw (new ModelNotFoundException)->setModel(Person::class, [$approval->personId]),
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
    }
}
