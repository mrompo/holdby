<?php

use App\Domain\Access\ActivationLinkLifetime;
use App\Domain\Access\PasswordPolicy;
use App\Domain\Access\PasswordProblem;

test('RF-04: la contraseña necesita 12 caracteres, sin contar bytes', function () {
    $problem = fn (string $password): ?PasswordProblem => PasswordPolicy::problem($password, 'Vera Ejemplo', 'vera@norte.example');

    expect($problem('once letras'))->toBe(PasswordProblem::TooShort)
        ->and($problem('ñññññññññññ'))->toBe(PasswordProblem::TooShort)
        ->and($problem('doce letras!'))->toBeNull()
        ->and($problem('ññññññññññññ frase'))->toBeNull();
});

test('RF-04: ni una contraseña común, ni el nombre, ni el correo, con cualquier mayúscula', function (string $password, PasswordProblem $expected) {
    expect(PasswordPolicy::problem($password, 'Vera Ejemplo', 'vera@norte.example'))->toBe($expected);
})->with([
    ['123456789012', PasswordProblem::TooCommon],
    ['PasswordPassword', PasswordProblem::TooCommon],
    ['Contraseña123', PasswordProblem::TooCommon],
    ['VERA EJEMPLO', PasswordProblem::OwnName],
    [' vera ejemplo ', PasswordProblem::OwnName],
    ['Vera@Norte.Example', PasswordProblem::OwnEmail],
]);

// bcrypt no mira lo que pasa de 72 bytes. Se cuentan bytes: una «ñ» o una vocal con tilde ocupan dos.
test('RF-04: la contraseña no pasa de 72 bytes', function (string $password, ?PasswordProblem $expected) {
    expect(PasswordPolicy::problem($password, 'Vera Ejemplo', 'vera@norte.example'))->toBe($expected);
})->with([
    '72 letras sin acento' => [str_repeat('a b ', 18), null],
    '73 letras sin acento' => [str_repeat('a b ', 18).'c', PasswordProblem::TooLong],
    '36 letras con acento, 72 bytes' => [str_repeat('á', 36), null],
    '36 letras con acento y una más, 73 bytes' => [str_repeat('á', 36).'a', PasswordProblem::TooLong],
]);

// bcrypt no admite el byte nulo: al calcular falla.
test('RF-04: una contraseña con un byte nulo se rechaza', function () {
    expect(PasswordPolicy::problem("una frase\0 bastante larga", 'Vera', 'vera@norte.example'))->toBe(PasswordProblem::UnusableCharacter);
});

// La web la toma por no escrita: con ella no se podría entrar.
test('RF-04: una contraseña de solo espacios se rechaza', function () {
    expect(PasswordPolicy::problem(str_repeat(' ', 12), 'Vera', 'vera@norte.example'))->toBe(PasswordProblem::Blank);
});

test('RF-04: cada motivo de rechazo se explica en español', function () {
    $messages = [];
    foreach (PasswordProblem::cases() as $problem) {
        $messages[$problem->name] = $problem->message();
    }

    expect($messages)->toBe([
        'UnusableCharacter' => 'La contraseña tiene un carácter que no se puede usar.',
        'TooShort' => 'Usa 12 caracteres como mínimo, sin contar los espacios de los extremos.',
        'TooLong' => 'La contraseña es demasiado larga: como mucho 72 caracteres, y menos si lleva acentos o emojis.',
        'Blank' => 'La contraseña no puede ser solo espacios.',
        'OwnName' => 'No uses tu nombre como contraseña: se adivina enseguida.',
        'OwnEmail' => 'No uses tu correo como contraseña: se adivina enseguida.',
        'TooCommon' => 'Es una de las contraseñas más usadas y se adivina enseguida. Elige otra.',
    ]);
});

test('RF-04: el primer enlace dura 7 días y el de recuperación, 48 horas', function () {
    $now = new DateTimeImmutable('2026-12-29 10:00:00+00:00');

    expect(ActivationLinkLifetime::expiresAt($now, everActivated: false)->format(DATE_ATOM))->toBe('2027-01-05T10:00:00+00:00')
        ->and(ActivationLinkLifetime::expiresAt($now, everActivated: true)->format(DATE_ATOM))->toBe('2026-12-31T10:00:00+00:00');
});

// «password» y cuatro espacios son doce caracteres, pero ocho de contraseña. Tampoco cuentan los que no se ven.
test('RF-04: los espacios de los extremos no cuentan para el mínimo', function (string $password, PasswordProblem $expected) {
    expect(PasswordPolicy::problem($password, 'Vera Ejemplo', 'vera@norte.example'))->toBe($expected);
})->with([
    'detrás' => ['password    ', PasswordProblem::TooShort],
    'detrás, otra' => ['qwerty      ', PasswordProblem::TooShort],
    'delante' => ['      123456', PasswordProblem::TooShort],
    'con eñe' => ['contraseña  ', PasswordProblem::TooShort],
    'espacios de no separación' => [str_repeat("\u{00A0}", 12), PasswordProblem::Blank],
    'espacios de ancho cero' => [str_repeat("\u{200B}", 12), PasswordProblem::Blank],
    'rellenos que no se ven' => [str_repeat("\u{3164}\u{2800}", 6), PasswordProblem::Blank],
    'de ancho cero alrededor' => ["\u{200B}\u{FEFF}once letras\u{2060}\u{00AD}", PasswordProblem::TooShort],
    'común con relleno' => ["passwordpassword\u{00A0}\u{200B}", PasswordProblem::TooCommon],
    'su nombre con relleno' => ["\u{200B}Vera Ejemplo\u{00A0}", PasswordProblem::OwnName],
]);

test('RF-04: con doce caracteres sin contar los extremos, la contraseña vale', function (string $password) {
    expect(PasswordPolicy::problem($password, 'Vera Ejemplo', 'vera@norte.example'))->toBeNull();
})->with(['  doce letras!  ', "\u{00A0}una frase bien larga\u{200B}", "doce\u{00A0}letras!"]);
