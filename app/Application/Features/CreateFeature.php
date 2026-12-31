<?php

declare(strict_types=1);

namespace App\Application\Features;

use App\Application\Organizations\NameTaken;
use App\Domain\Features\FeatureDetails;
use App\Domain\Projects\ProjectPermission;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Database\UniqueIndex;
use App\Infrastructure\Features\Feature;
use App\Infrastructure\Projects\ProjectWorker;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

final class CreateFeature
{
    public function __construct(private readonly ProjectWorker $worker) {}

    /** @throws NameTaken */
    public function handle(Person $actor, int $projectId, FeatureDetails $details): Feature
    {
        try {
            return DB::transaction(function () use ($actor, $projectId, $details): Feature {
                $project = $this->worker->project($this->worker->lock($actor), $projectId, ProjectPermission::CreateFeatures);

                return Feature::query()->create([
                    'organization_id' => $project->organization_id,
                    'project_id' => $project->id,
                    'name' => $details->name,
                    'target_date' => $details->targetDate,
                    'task_url' => $details->taskUrl,
                ]);
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw UniqueIndex::broke($exception, 'features_name_unique') ? new NameTaken : $exception;
        }
    }
}
