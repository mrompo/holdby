<?php

declare(strict_types=1);

namespace App\Http;

/**
 * La dirección de un estilo, un guion o un icono, con algo detrás que la cambia cuando el navegador tiene que
 * volver a pedirlo. Publicada, el commit. En desarrollo no hay commit y los archivos cambian sin él, también
 * al cambiar de rama: lo que se añade sale del contenido del archivo.
 */
final class AssetUrl
{
    public static function for(string $path): string
    {
        $version = config('holdby.version');

        if ($version === 'desarrollo') {
            $version .= '-'.hash_file('xxh32', public_path($path));
        }

        return asset($path).'?v='.$version;
    }
}
