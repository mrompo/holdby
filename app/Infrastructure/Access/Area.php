<?php

declare(strict_types=1);

namespace App\Infrastructure\Access;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property int $organization_id
 * @property string $name
 */
final class Area extends Model
{
    protected $fillable = ['organization_id', 'name'];

    /** @return BelongsToMany<Person, $this> */
    public function people(): BelongsToMany
    {
        return $this->belongsToMany(Person::class)->orderBy('people.name')->orderBy('people.id');
    }
}
