<?php

declare(strict_types=1);

namespace App\Application\Features;

use App\Application\Organizations\ChangedMeanwhile;
use App\Application\Organizations\NameTaken;
use App\Domain\Features\FeatureDetails;
use App\Domain\Projects\ProjectPermission;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Database\UniqueIndex;
use App\Infrastructure\Features\Feature;
use App\Infrastructure\Projects\ProjectWorker;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

final class UpdateFeature
{
    public function __construct(private readonly ProjectWorker $worker) {}

    /**
     * @param  FeatureDetails  $seen  Cómo la veía quien la cambia.
     *
     * @throws ChangedMeanwhile
     * @throws NameTaken
     */
    public function handle(Person $actor, int $featureId, FeatureDetails $seen, FeatureDetails $details): void
    {
        try {
            DB::transaction(function () use ($actor, $featureId, $seen, $details): void {
                $person = $this->worker->lock($actor);
                // Sin pedir su clave: quien crea a la vez un bloqueo en ella no tiene por qué esperar.
                $feature = Feature::query()->where('organization_id', $person->organization_id)->lock('for no key update')->findOrFail($featureId);
                $this->worker->project($person, $feature->project_id, ProjectPermission::CreateFeatures);
                $current = $feature->details();

                // Si ya está como se quería, no hay nada que pisar.
                if (! $current->equals($seen) && ! $current->equals($details)) {
                    throw new ChangedMeanwhile;
                }

                $feature->update(['name' => $details->name, 'target_date' => $details->targetDate, 'task_url' => $details->taskUrl]);
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw UniqueIndex::broke($exception, 'features_name_unique') ? new NameTaken : $exception;
        }
    }
}
