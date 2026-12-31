<?php

declare(strict_types=1);

namespace App\Infrastructure\Features;

use App\Domain\Features\FeatureDetails;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * El trabajo que detienen unos bloqueos (RF-03).
 *
 * @property int $id
 * @property int $organization_id
 * @property int $project_id
 * @property string $name
 * @property CarbonImmutable|null $target_date
 * @property string|null $task_url
 */
final class Feature extends Model
{
    protected $fillable = ['organization_id', 'project_id', 'name', 'target_date', 'task_url'];

    public function details(): FeatureDetails
    {
        return new FeatureDetails($this->name, $this->target_date, $this->task_url);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['target_date' => 'immutable_date'];
    }
}
