<?php

declare(strict_types=1);

namespace App\Infrastructure\Access;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * El enlace que una persona puede usar ahora. No guarda el enlace, solo su huella.
 *
 * @property int $id
 * @property int $person_id
 * @property int $given_by_id
 * @property string $token_hash
 * @property CarbonImmutable $expires_at
 */
final class ActivationLink extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['person_id', 'given_by_id', 'token_hash', 'expires_at'];

    protected $hidden = ['token_hash'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['expires_at' => 'immutable_datetime', 'created_at' => 'immutable_datetime'];
    }
}
