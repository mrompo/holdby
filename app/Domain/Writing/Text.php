<?php

declare(strict_types=1);

namespace App\Domain\Writing;

use Normalizer;

/** La regla de los textos que escribe una persona: cómo se guardan y por qué se rechazan. */
final class Text
{
    /**
     * Todo espacios o cosas que no se ven: controles, caracteres de relleno, el braille en blanco y la nota sin cabeza.
     * No se usa «Cf», los de formato: cuenta también signos que se pintan, como los que en árabe van delante de un año.
     */
    private const string UNSEEN = '/\A[\p{Z}\s\p{Cc}\p{DI}\x{2800}\x{1D159}]*+\z/u';

    /**
     * Lo que se quita de los extremos: los espacios y lo que no se ve. Tiene que incluir todo lo que Laravel quita de
     * los formularios, o lo guardado no coincidiría con lo que vuelve de uno. Se quedan los que acaban un emoji.
     */
    private const string EDGE = '(?![\x{FE00}-\x{FE0F}\x{E0021}-\x{E007F}])[\p{Z}\s\p{DI}\x{2800}\x{1D159}]';

    /**
     * Como se guarda: sin lo que sobra en los extremos, con un solo tipo de salto de línea y con cada letra unida
     * a su tilde, que al pegar puede llegar aparte. Así «Sí» es siempre el mismo texto.
     */
    public static function clean(string $written): string
    {
        $text = self::trim($written);
        $joined = Normalizer::normalize($text, Normalizer::FORM_C);

        return $joined === false ? $text : $joined;
    }

    /**
     * Sin lo que sobra en los extremos y con un solo tipo de salto de línea, que el navegador puede cambiar. Para un
     * enlace, que no se puede escribir de otra forma sin arriesgarse a que lleve a otro sitio.
     */
    public static function trim(string $written): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $written);

        // Con un texto que no es UTF-8 no se puede mirar carácter a carácter: se deja como está y se rechaza.
        return preg_replace('/\A(?:'.self::EDGE.')++|(?<!'.self::EDGE.')(?:'.self::EDGE.')++\z/u', '', $text) ?? $text;
    }

    /**
     * Para saber si dos textos se leen igual: como se ven y sin mayúsculas. Quien compare textos en la app usa esta
     * forma y no otra propia. Tampoco cuentan los signos de formato que sí se ven: así se compararon los nombres de las
     * features ya guardadas. Un texto que solo lleva esos signos queda vacío, salvo que se pida contarlos.
     */
    public static function readAs(string $written, bool $withSigns = false): string
    {
        return mb_strtolower(self::seenAs($written, $withSigns ? '\p{DI}' : '\p{Cf}\p{DI}'));
    }

    /**
     * Si entre dos textos solo cambian los espacios, los saltos de línea o caracteres que por sí solos no se ven. Alguno
     * cambia cómo se ven los demás, como el que separa dos letras árabes, y también cuenta. No cuentan una mayúscula ni
     * lo que cambia un emoji: lo que une a una familia o distingue dos banderas tampoco se ve suelto.
     */
    public static function looksLike(string $one, string $other): bool
    {
        return self::seenAs($one, '\p{DI}') === self::seenAs($other, '\p{DI}') && self::emojis($one) === self::emojis($other);
    }

    /** @return list<string> Cada emoji entero, con todo lo que lo forma: también las banderas de país y las teclas, como 1️⃣. */
    private static function emojis(string $written): array
    {
        // Detrás de una bandera de país, PCRE separa lo que va pegado a ella.
        preg_match_all('/\X[\p{M}\x{200C}\x{200D}\x{E0020}-\x{E007F}]*+/u', $written, $found);

        return array_values(preg_grep('/\p{Extended_Pictographic}|\p{RI}|\x{20E3}/u', $found[0]) ?: []);
    }

    /**
     * Como se ve: sin lo que no se ve y con un solo espacio entre palabras. Lo que no se ve se quita antes de unir las
     * tildes: puede estar entre una letra y la suya. Tres caracteres de relleno dejan un hueco y cuentan como un espacio;
     * los demás, como U+3164, no se pintan. `$unseen` son las propiedades de Unicode de lo que se quita.
     */
    private static function seenAs(string $written, string $unseen): string
    {
        $seen = preg_replace(['/[\x{1160}\x{FFA0}\x{2800}]/u', '/['.$unseen.'\x{1D159}]+/u', '/[\p{Z}\s]+/u'], [' ', '', ' '], $written) ?? $written;

        return self::clean($seen);
    }

    /** El primer motivo por el que un texto no vale, o nada si vale. */
    public static function problem(string $written, int $maxLength, bool $multiline = false): ?TextProblem
    {
        if (! mb_check_encoding($written, 'UTF-8')) {
            return TextProblem::Unusable;
        }

        $text = self::clean($written);

        return match (true) {
            preg_match(self::UNSEEN, $text) === 1 => TextProblem::Missing,
            preg_match($multiline ? '/[^\P{Cc}\n\t]/u' : '/\p{Cc}/u', $text) === 1 => TextProblem::Unusable,
            mb_strlen($text) > $maxLength => TextProblem::TooLong,
            default => null,
        };
    }
}
