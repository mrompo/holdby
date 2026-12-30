<?php

declare(strict_types=1);

namespace App\Http\Access;

use App\Infrastructure\Access\Person;

/** La página a la que llega cada persona si no ha pedido otra. */
final class LandingPage
{
    public static function for(Person $person): string
    {
        return route($person->is_holdby_admin ? 'organizations' : 'projects');
    }

    /** Tras entrar: la página que había pedido, salvo que sea una que no puede abrir. */
    public static function after(Person $person, ?string $requested): string
    {
        if ($requested === null) {
            return self::for($person);
        }

        // Como la lee el enrutador: decodificada y sin barras de más.
        $path = trim(rawurldecode((string) parse_url($requested, PHP_URL_PATH)), '/');
        $forbidden = $person->is_holdby_admin && $path === trim(route('projects', absolute: false), '/');

        return $forbidden ? self::for($person) : $requested;
    }
}
