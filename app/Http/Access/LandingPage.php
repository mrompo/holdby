<?php

declare(strict_types=1);

namespace App\Http\Access;

use App\Infrastructure\Access\Person;
use App\Infrastructure\Projects\ProjectTeam;

/** La página a la que llega cada persona si no ha pedido otra. */
final class LandingPage
{
    public static function for(Person $person): string
    {
        if ($person->is_holdby_admin) {
            return route('organizations');
        }

        $projects = resolve(ProjectTeam::class)->projectsOf($person);

        // Con uno solo no hay nada que elegir (RF-34).
        return count($projects) === 1 ? route('projects.show', $projects[0]->id) : route('projects');
    }

    /** Tras entrar: la página que había pedido, salvo que sea una que no puede abrir. */
    public static function after(Person $person, ?string $requested): string
    {
        if ($requested === null) {
            return self::for($person);
        }

        // Como la lee el enrutador: decodificada y sin barras de más.
        $path = trim(rawurldecode((string) parse_url($requested, PHP_URL_PATH)), '/');
        // «Mis proyectos» y la página de cada uno.
        $forbidden = $person->is_holdby_admin && str_starts_with("{$path}/", trim(route('projects', absolute: false), '/').'/');

        return $forbidden ? self::for($person) : $requested;
    }
}
