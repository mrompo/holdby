<?php

declare(strict_types=1);

namespace App\Http\Access;

use App\Infrastructure\Access\Person;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class PasswordLoginMethod implements LoginMethod
{
    private const string WRONG_CREDENTIALS = 'No hemos podido entrar. Revisa el correo y la contraseña.';

    public function name(): string
    {
        return 'password';
    }

    public function view(): string
    {
        return 'login.password';
    }

    public function identify(Request $request): string
    {
        /** @var array{email: string, password: string} $data */
        $data = Validator::make($request->only('email', 'password'), [
            'email' => ['required', 'string', 'max:254'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Escribe tu correo.',
            'email.string' => 'Escribe tu correo.',
            'email.max' => 'Ese correo es demasiado largo.',
            'password.required' => 'Escribe tu contraseña.',
            'password.string' => 'Escribe tu contraseña.',
        ])->validate();

        // Tarda lo mismo si el correo no tiene cuenta que si la contraseña no es la suya.
        $valid = Auth::validate([
            'email' => fn (Builder $query) => Person::whereEmail($query, $data['email']),
            'password' => $data['password'],
        ]);

        if (! $valid) {
            throw ValidationException::withMessages(['login' => self::WRONG_CREDENTIALS]);
        }

        return $data['email'];
    }
}
