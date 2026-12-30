<?php

declare(strict_types=1);

namespace App\Infrastructure\Access;

use App\Domain\Access\LinkEventType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Un apunte del registro de enlaces. La base de datos no deja cambiarlo ni borrarlo.
 *
 * @property int $id
 * @property int $organization_id
 * @property int $person_id
 * @property int $actor_id
 * @property LinkEventType $type
 * @property CarbonImmutable $occurred_at
 */
final class LinkEvent extends Model
{
    public $timestamps = false;

    protected $fillable = ['organization_id', 'person_id', 'actor_id', 'type', 'occurred_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['type' => LinkEventType::class, 'occurred_at' => 'immutable_datetime'];
    }
}
