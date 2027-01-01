<?php

declare(strict_types=1);

namespace App\Infrastructure\Features;

use App\Domain\Features\FeatureDetails;
use App\Domain\Writing\Text;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * El trabajo que detienen unos bloqueos (RF-03).
 *
 * @property int $id
 * @property int $organization_id
 * @property int $project_id
 * @property string $name
 * @property string $read_as Cómo se lee su nombre: dos del mismo proyecto no pueden leerse igual.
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

    protected static function booted(): void
    {
        self::saving(function (self $feature): void {
            $feature->read_as = Text::readAs($feature->name);
        });
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['target_date' => 'immutable_date'];
    }
}
