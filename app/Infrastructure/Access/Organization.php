<?php

declare(strict_types=1);

namespace App\Infrastructure\Access;

use Database\Factories\OrganizationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property int|null $first_admin_id
 */
final class Organization extends Model
{
    /** @use HasFactory<OrganizationFactory> */
    use HasFactory;

    protected $fillable = ['name', 'first_admin_id'];

    /** @return HasMany<Person, $this> */
    public function administrators(): HasMany
    {
        return $this->hasMany(Person::class)->where('is_organization_admin', true)->orderBy('name')->orderBy('id');
    }

    protected static function newFactory(): OrganizationFactory
    {
        return OrganizationFactory::new();
    }
}
