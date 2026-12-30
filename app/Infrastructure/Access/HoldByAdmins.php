<?php

declare(strict_types=1);

namespace App\Infrastructure\Access;

use Illuminate\Auth\Access\AuthorizationException;

final class HoldByAdmins
{
    /**
     * Comprueba que sigue administrando HoldBy y bloquea su fila hasta que acabe la transacción:
     * quien pierda el permiso a la vez no llega a hacer el cambio.
     *
     * $actor es la cuenta tal como se autenticó la petición. Si su contraseña ha cambiado desde entonces,
     * como al recuperarla por consola, lo que se pidió con la anterior tampoco se aplica.
     */
    public function lock(Person $actor): Person
    {
        $admin = Person::query()->whereKey($actor->id)->lock('for no key update')->first();

        if ($admin === null || ! $admin->is_holdby_admin || $admin->password !== $actor->password) {
            throw new AuthorizationException('No tienes permiso para hacer esto.');
        }

        return $admin;
    }
}
