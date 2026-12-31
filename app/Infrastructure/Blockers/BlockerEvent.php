<?php

declare(strict_types=1);

namespace App\Infrastructure\Blockers;

use App\Domain\Blockers\BlockerAction;
use App\Infrastructure\Access\Person;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Algo que se le hizo a un bloqueo. La base de datos no deja cambiarlo ni borrarlo.
 *
 * @property int $id
 * @property int $organization_id
 * @property int $blocker_id
 * @property int $actor_id
 * @property BlockerAction $action
 * @property CarbonImmutable $occurred_at
 * @property-read Person $actor
 */
final class BlockerEvent extends Model
{
    public $timestamps = false;

    protected $fillable = ['organization_id', 'blocker_id', 'actor_id', 'action', 'occurred_at'];

    /** @return BelongsTo<Person, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['action' => BlockerAction::class, 'occurred_at' => 'immutable_datetime'];
    }
}
