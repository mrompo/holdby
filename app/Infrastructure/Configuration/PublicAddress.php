<?php

declare(strict_types=1);

namespace App\Infrastructure\Configuration;

use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;

/**
 * La dirección pública (RNF-16). HoldBy solo se abre con su nombre: si no se puede leer, no se abriría ninguna página, y
 * la comprobación del sistema diría que todo va bien.
 */
final class PublicAddress
{
    public static function ensureValid(string $url): void
    {
        if (! self::isValid($url)) {
            throw new RuntimeException(
                "HoldBy no puede arrancar. APP_URL no admite «{$url}»: tiene que ser una sola dirección completa, como https://holdby.example. "
                .'El principio va en minúsculas, y el nombre, sin espacios, tildes, eñes, guiones bajos ni punto final.',
            );
        }
    }

    private static function isValid(string $url): bool
    {
        if (filter_var($url, FILTER_VALIDATE_URL) === false || preg_match('#^https?://#', $url) !== 1) {
            return false;
        }

        try {
            // Laravel la usa así en la consola y rechaza más cosas, como «https://192.168.1».
            $name = Request::create($url)->getHost();
        } catch (BadRequestException) {
            return false;
        }

        // Con un punto final el nombre es otro: el navegador no lo pone. Y en el puerto 0 no escucha nadie.
        return ! str_ends_with($name, '.') && parse_url($url, PHP_URL_PORT) !== 0;
    }

    /** Su nombre, sin mayúsculas: el navegador lo pide así. */
    public static function name(): string
    {
        return strtolower((string) parse_url(self::url(), PHP_URL_HOST));
    }

    /** El nombre y, si lo lleva, el puerto. */
    public static function nameAndPort(): string
    {
        $port = parse_url(self::url(), PHP_URL_PORT);

        return self::name().(is_int($port) ? ':'.$port : '');
    }

    /** Sin lo que vaya detrás del nombre y el puerto. */
    public static function origin(): string
    {
        return parse_url(self::url(), PHP_URL_SCHEME).'://'.self::nameAndPort();
    }

    private static function url(): string
    {
        return config()->string('app.url');
    }
}
