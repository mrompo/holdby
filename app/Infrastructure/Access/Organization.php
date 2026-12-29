<?php

declare(strict_types=1);

namespace App\Infrastructure\Access;

use Database\Factories\OrganizationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 */
final class Organization extends Model
{
    /** @use HasFactory<OrganizationFactory> */
    use HasFactory;

    protected $fillable = ['name'];

    protected static function newFactory(): OrganizationFactory
    {
        return OrganizationFactory::new();
    }
}
