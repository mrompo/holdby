<?php

declare(strict_types=1);

namespace App\Domain\Access;

/** Por qué una contraseña no vale. El texto lo leen quien activa su cuenta y quien usa la consola. */
enum PasswordProblem
{
    case UnusableCharacter;
    case TooShort;
    case TooLong;
    case Blank;
    case OwnName;
    case OwnEmail;
    case TooCommon;

    public function message(): string
    {
        return match ($this) {
            self::UnusableCharacter => 'La contraseña tiene un carácter que no se puede usar.',
            self::TooShort => 'Usa '.PasswordPolicy::MINIMUM_CHARACTERS.' caracteres como mínimo, sin contar los espacios de los extremos.',
            self::TooLong => 'La contraseña es demasiado larga: como mucho 72 caracteres, y menos si lleva acentos o emojis.',
            self::Blank => 'La contraseña no puede ser solo espacios.',
            self::OwnName => 'No uses tu nombre como contraseña: se adivina enseguida.',
            self::OwnEmail => 'No uses tu correo como contraseña: se adivina enseguida.',
            self::TooCommon => 'Es una de las contraseñas más usadas y se adivina enseguida. Elige otra.',
        };
    }
}
