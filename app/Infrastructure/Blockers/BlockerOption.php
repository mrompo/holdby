<?php

declare(strict_types=1);

namespace App\Infrastructure\Blockers;

use Illuminate\Database\Eloquent\Model;

/**
 * Una de las opciones entre las que se responde, en el orden en que se escribieron.
 *
 * @property int $id
 * @property int $organization_id
 * @property int $blocker_id
 * @property int $position
 * @property string $text
 * @property bool $is_recommended
 */
final class BlockerOption extends Model
{
    public $timestamps = false;

    protected $fillable = ['organization_id', 'blocker_id', 'position', 'text', 'is_recommended'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_recommended' => 'boolean'];
    }
}
