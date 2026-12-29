<?php

declare(strict_types=1);

namespace App\Domain\Access;

/**
 * Las contraseñas más usadas, en minúsculas. Solo las de 12 caracteres o más: las cortas ya no valen.
 * Va en la app para no depender de un servicio externo.
 */
final class CommonPasswords
{
    public const array LIST = [
        '000000000000', '012345678910', '0123456789ab', '100200300400', '111111111111', '112233445566',
        '121212121212', '123123123123', '123412341234', '123456123456', '123456789012', '1234567890123',
        '12345678901234', '123456789012345', '1234567890123456', '123456789abc', '1q2w3e4r5t6y', '1q2w3e4r5t6y7u',
        '1qaz2wsx3edc', '1qaz2wsx3edc4rfv', '222222222222', '333333333333', '444444444444', '555555555555',
        '654321654321', '666666666666', '777777777777', '888888888888', '999999999999', 'aaaaaaaaaaaa',
        'abc123456789', 'abcabcabcabc', 'abcd12345678', 'abcdefgh1234', 'abcdefghijkl', 'abcdefghijklm',
        'admin1234567', 'admin12345678', 'adminadminadmin', 'administracion', 'administración', 'administrador',
        'administrador1', 'administrator', 'administrator1', 'asdfasdfasdf', 'asdfghjkl123', 'asdfghjklasd',
        'barcelona123', 'barcelona1234', 'baseball1234', 'bienvenido12', 'bienvenido123', 'bienvenido1234',
        'changeme1234', 'changeme12345', 'clave1234567', 'clave12345678', 'contrasena123', 'contrasena1234',
        'contrasena12345', 'contrasena123456', 'contrasenacontrasena', 'contraseña123', 'contraseña1234',
        'contraseña12345', 'contraseña123456', 'contraseñacontraseña', 'dragon123456', 'espana123456',
        'españa123456', 'football1234', 'futbol123456', 'holahola1234', 'holaholahola', 'holamundo123',
        'holdby123456', 'holdbyholdby', 'iloveyou1234', 'iloveyou12345', 'iloveyouforever', 'letmein123456',
        'mariposa1234', 'micontrasena', 'micontrasena1', 'micontraseña', 'micontraseña1', 'monkey123456',
        'mypassword123', 'newpassword123', 'p@ssw0rd1234', 'p@ssword1234', 'passw0rd1234', 'password1234',
        'password12345', 'password123456', 'password1234567', 'password12345678', 'password2024', 'password2025',
        'password2026', 'password2027', 'passwordpassword', 'princesa1234', 'princess1234', 'q1w2e3r4t5y6',
        'qazwsxedcrfv', 'qwerty123456', 'qwerty1234567', 'qwerty12345678', 'qwertyqwerty', 'qwertyuiop12',
        'qwertyuiop123', 'qwertyuiopas', 'qwertyuiopasdfgh', 'realmadrid123', 'realmadrid1234', 'secreto12345',
        'starwars1234', 'sunshine1234', 'superman1234', 'teamomuchisimo', 'tequieromucho', 'trustno11234',
        'usuario123456', 'welcome12345', 'welcome123456', 'welcome1234567', 'whatever1234', 'zxcvbnm12345',
        'zxcvbnmasdfg',
    ];
}
