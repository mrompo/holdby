<?php

declare(strict_types=1);

namespace App\Http\Access;

use Illuminate\Http\Request;
use SensitiveParameter;

/** El secreto de un enlace de activación, tal como llega en el cuerpo de la petición (RF-04). */
final class PastedLink
{
    /** El secreto, o nada si lo enviado no lleva ninguno. Vale el enlace, el mensaje entero o solo el secreto. */
    public static function secret(#[SensitiveParameter] Request $request): ?string
    {
        $text = self::text($request);
        // El del enlace, actual o antiguo, antes que otro texto parecido: el mensaje lleva nombres delante.
        $found = preg_match('~/activar[#/]([0-9a-f]{64})(?![0-9a-f])~i', $text, $match) === 1
            || preg_match('/(?<![0-9a-f])([0-9a-f]{64})(?![0-9a-f])/i', $text, $match) === 1;

        return $found ? strtolower($match[1]) : null;
    }

    public static function isMissing(#[SensitiveParameter] Request $request): bool
    {
        return trim(self::text($request)) === '';
    }

    private static function text(#[SensitiveParameter] Request $request): string
    {
        $pasted = $request->input('link');

        return is_string($pasted) ? $pasted : '';
    }
}
