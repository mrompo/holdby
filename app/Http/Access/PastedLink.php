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
        $found = preg_match('/(?<![0-9a-f])[0-9a-f]{64}(?![0-9a-f])/i', self::text($request), $match);

        return $found === 1 ? strtolower($match[0]) : null;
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
