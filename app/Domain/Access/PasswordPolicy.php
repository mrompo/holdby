<?php

declare(strict_types=1);

namespace App\Domain\Access;

use SensitiveParameter;

/** La regla de las contraseñas, la misma al activar una cuenta y en la consola. */
final class PasswordPolicy
{
    public const int MINIMUM_CHARACTERS = 12;

    /** bcrypt no mira lo que pasa de aquí. Son bytes: una vocal con tilde ocupa dos. */
    public const int MAXIMUM_BYTES = 72;

    /** Espacios y lo que no se ve: controles, formatos, caracteres de relleno y el braille en blanco. */
    private const string UNSEEN = '[\p{Z}\s\p{Cc}\p{Cf}\p{DI}\x{2800}]++';

    /** El primer motivo por el que no vale, o nada si vale. */
    public static function problem(#[SensitiveParameter] string $password, string $name, string $email): ?PasswordProblem
    {
        if (str_contains($password, "\0")) {
            return PasswordProblem::UnusableCharacter;
        }

        // Antes de recortar: así no se recorre un texto enorme.
        if (strlen($password) > self::MAXIMUM_BYTES) {
            return PasswordProblem::TooLong;
        }

        // Lo de los extremos no cuenta, aunque se guarda: la contraseña queda como se escribió.
        $trimmed = self::trimmed($password);
        $plain = mb_strtolower($trimmed);

        return match (true) {
            $trimmed === '' => PasswordProblem::Blank,
            mb_strlen($trimmed) < self::MINIMUM_CHARACTERS => PasswordProblem::TooShort,
            $plain === self::comparable($name) => PasswordProblem::OwnName,
            $plain === self::comparable($email) => PasswordProblem::OwnEmail,
            in_array($plain, CommonPasswords::LIST, true) => PasswordProblem::TooCommon,
            default => null,
        };
    }

    private static function comparable(#[SensitiveParameter] string $text): string
    {
        return mb_strtolower(self::trimmed($text));
    }

    private static function trimmed(#[SensitiveParameter] string $text): string
    {
        // Con un texto que no es UTF-8 no se puede mirar carácter a carácter: se deja como está.
        return preg_replace('/\A'.self::UNSEEN.'|'.self::UNSEEN.'\z/u', '', $text) ?? $text;
    }
}
