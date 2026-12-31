<?php

declare(strict_types=1);

namespace App\Infrastructure\Access;

use Carbon\CarbonImmutable;
use Database\Factories\PersonFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Carbon;
use Spatie\Permission\Traits\HasRoles;

/**
 * Quien usa HoldBy con su cuenta.
 *
 * @property int $id
 * @property int|null $organization_id
 * @property string $name
 * @property string $email
 * @property string|null $password
 * @property bool $is_holdby_admin
 * @property bool $is_organization_admin
 * @property CarbonImmutable|null $activated_at
 * @property CarbonImmutable|null $first_activated_at
 * @property CarbonImmutable|null $deactivated_at
 * @property CarbonImmutable|null $reactivated_at
 * @property Carbon $created_at
 */
final class Person extends User
{
    /** @use HasFactory<PersonFactory> */
    use HasFactory;

    // Sus roles son de cada proyecto: se comprueban con ProjectPermissions (ADR 0010).
    use HasRoles;

    protected $table = 'people';

    protected $fillable = [
        'organization_id', 'name', 'email', 'password', 'is_holdby_admin', 'is_organization_admin',
        'activated_at', 'first_activated_at', 'deactivated_at', 'reactivated_at',
    ];

    // Como en la base de datos, para que un objeto recién creado no los tenga vacíos.
    protected $attributes = ['is_holdby_admin' => false, 'is_organization_admin' => false];

    protected $hidden = ['password'];

    // No hay «Recordarme», así que no hay testigo que guardar.
    protected $rememberTokenName = '';

    /** @return BelongsToMany<Area, $this> */
    public function areas(): BelongsToMany
    {
        return $this->belongsToMany(Area::class)->orderBy('areas.name')->orderBy('areas.id');
    }

    /**
     * El correo en la forma en la que se compara: sin espacios alrededor y en minúsculas.
     */
    public static function normalizedEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    /**
     * @param  Builder<Person>  $query
     */
    public static function whereEmail(Builder $query, string $email): void
    {
        // PostgreSQL rechaza con un error lo que no es texto. Ningún correo lo es así.
        if (! mb_check_encoding($email, 'UTF-8') || str_contains($email, "\0")) {
            $query->whereRaw('false');

            return;
        }

        $query->whereRaw('lower(email) = ?', [self::normalizedEmail($email)]);
    }

    public static function findByEmail(string $email): ?self
    {
        return self::query()->where(fn (Builder $query) => self::whereEmail($query, $email))->first();
    }

    protected static function newFactory(): PersonFactory
    {
        return PersonFactory::new();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_holdby_admin' => 'boolean',
            'is_organization_admin' => 'boolean',
            'activated_at' => 'immutable_datetime',
            'first_activated_at' => 'immutable_datetime',
            'deactivated_at' => 'immutable_datetime',
            'reactivated_at' => 'immutable_datetime',
        ];
    }
}
