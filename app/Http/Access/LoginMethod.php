<?php

declare(strict_types=1);

namespace App\Http\Access;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Una forma de entrar (ADR 0013). Solo comprueba quién es alguien: ni abre la sesión ni conoce los permisos.
 */
interface LoginMethod
{
    /**
     * Quien comprueba la contraseña guardada en HoldBy anota aquí, en la petición, la huella que ha
     * comprobado. El paso común no abre la sesión si para entonces es otra.
     */
    public const string CHECKED_PASSWORD = 'checked_password';

    /** El nombre con el que se activa y que va en la dirección del formulario. */
    public function name(): string;

    /** La vista con la que se ofrece en la página de entrada. */
    public function view(): string;

    /**
     * El correo verificado de quien intenta entrar.
     *
     * @throws ValidationException si no puede comprobarlo
     */
    public function identify(Request $request): string;
}
