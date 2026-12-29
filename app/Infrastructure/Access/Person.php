<?php

declare(strict_types=1);

namespace App\Infrastructure\Access;

use Database\Factories\PersonFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User;

/**
 * Quien usa HoldBy con su cuenta.
 *
 * @property int $id
 * @property int $organization_id
 * @property string $name
 * @property string $email
 * @property string|null $password
 */
final class Person extends User
{
    /** @use HasFactory<PersonFactory> */
    use HasFactory;

    protected $table = 'people';

    protected $fillable = ['organization_id', 'name', 'email', 'password'];

    protected $hidden = ['password'];

    // No hay «Recordarme», así que no hay testigo que guardar.
    protected $rememberTokenName = '';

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
        $query->whereRaw('lower(email) = ?', [self::normalizedEmail($email)]);
    }

    protected static function newFactory(): PersonFactory
    {
        return PersonFactory::new();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }
}
