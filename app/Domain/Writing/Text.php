<?php

declare(strict_types=1);

namespace App\Domain\Writing;

use Normalizer;

/** La regla de los textos que escribe una persona: cómo se guardan y por qué se rechazan. */
final class Text
{
    /** Todo espacios o cosas que no se ven: controles, formatos, caracteres de relleno, el braille en blanco y la nota sin cabeza. */
    private const string UNSEEN = '/\A[\p{Z}\s\p{Cc}\p{Cf}\p{DI}\x{2800}\x{1D159}]*+\z/u';

    /**
     * Lo que se quita de los extremos: los espacios y lo que no se ve. Tiene que incluir todo lo que Laravel quita de
     * los formularios, o lo guardado no coincidiría con lo que vuelve de uno. Se quedan los que acaban un emoji.
     */
    private const string EDGE = '(?![\x{FE00}-\x{FE0F}\x{E0021}-\x{E007F}])[\p{Z}\s\p{Cf}\p{DI}\x{2800}\x{1D159}]';

    /** Lo que hace leer de derecha a izquierda en cualquier texto, y las letras que se leen así. Con ellas, cualquier marca de dirección mueve algo. */
    private const string REVERSES = '/[\x{061C}\x{200F}\x{202B}\x{202E}\x{2067}\p{Hebrew}\p{Arabic}\p{Syriac}\p{Thaana}\p{Nko}]/u';

    private const string DIRECTION = '\x{061C}\x{200E}\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}';

    /** Una letra que puede cambiar de forma según se una a la siguiente, como las árabes o las hindis. En la duda, cuenta. */
    private const string JOINS = '/(?![\p{Latin}\p{Greek}\p{Cyrillic}\p{Hebrew}\p{Han}\p{Hiragana}\p{Katakana}\p{Hangul}\p{Common}])\p{L}/u';

    /** Lo que impide o fuerza esa unión. */
    private const string JOINERS = '\x{200C}\x{200D}';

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
     * forma y no otra propia.
     */
    public static function readAs(string $written): string
    {
        return mb_strtolower(self::seenAs($written));
    }

    /**
     * Si dos textos se ven iguales, aunque uno tenga otros espacios o algo que no se ve. Una mayúscula sí se ve, y
     * también lo que cambia un emoji: lo que une a una familia o distingue dos banderas no se ve suelto. Y lo que hace
     * leer un trozo de derecha a izquierda, que cambia las letras de sitio, o lo que cambia su forma porque las une.
     */
    public static function looksLike(string $one, string $other): bool
    {
        return self::seenAs($one) === self::seenAs($other) && self::emojis($one) === self::emojis($other) && self::marked($one) === self::marked($other);
    }

    /** El texto como se ve y con sus marcas de dirección o de unión, si pueden cambiar algo de sitio o de forma. */
    private static function marked(string $written): ?string
    {
        $marks = (preg_match(self::REVERSES, $written) === 1 ? self::DIRECTION : '').(preg_match(self::JOINS, $written) === 1 ? self::JOINERS : '');

        return $marks === '' ? null : self::seenAs($written, "(?![{$marks}])");
    }

    /** @return list<string> Cada emoji entero, con todo lo que lo forma. */
    private static function emojis(string $written): array
    {
        preg_match_all('/\X/u', $written, $found);

        return array_values(preg_grep('/\p{Extended_Pictographic}/u', $found[0]) ?: []);
    }

    /**
     * Como se ve: sin lo que no se ve y con un solo espacio entre palabras. Lo que no se ve se quita antes de unir las
     * tildes: puede estar entre una letra y la suya. Tres caracteres de relleno dejan un hueco y cuentan como un espacio;
     * los demás, como U+3164, no se pintan. Con `$except` se queda algo de lo que no se ve.
     */
    private static function seenAs(string $written, string $except = ''): string
    {
        $seen = preg_replace(['/[\x{1160}\x{FFA0}\x{2800}]/u', '/(?:'.$except.'[\p{Cf}\p{DI}\x{1D159}])+/u', '/[\p{Z}\s]+/u'], [' ', '', ' '], $written) ?? $written;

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
