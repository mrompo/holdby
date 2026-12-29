<?php

declare(strict_types=1);

namespace App\Http\Access;

use App\Infrastructure\Access\LoginAttempts;
use App\Infrastructure\Access\Person;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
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

        $attempt = LoginAttempts::reserve($this->limits($data['email'], (string) $request->ip()));

        if ($attempt->wait > 0) {
            throw ValidationException::withMessages([
                'login' => trans_choice(
                    'Demasiados intentos. Vuelve a probar dentro de :count segundo.|Demasiados intentos. Vuelve a probar dentro de :count segundos.',
                    $attempt->wait,
                ),
            ]);
        }

        if (! $this->matches($data['email'], $data['password'])) {
            throw ValidationException::withMessages(['login' => self::WRONG_CREDENTIALS]);
        }

        // Entrar bien no es un fallo.
        $attempt->release();

        return $data['email'];
    }

    private function matches(string $email, string $password): bool
    {
        // bcrypt no admite el byte nulo: al calcular falla, y al comprobar corta por él y daría por buena
        // la contraseña seguida de cualquier cosa. Se rechaza antes, igual haya cuenta o no.
        if (str_contains($password, "\0")) {
            return false;
        }

        $hash = Person::findByEmail($email)?->password;

        if ($hash === null) {
            // Sin cuenta o sin contraseña se hace el mismo cálculo: si no, el tiempo diría quién tiene cuenta.
            Hash::make($password);

            return false;
        }

        return Hash::check($password, $hash);
    }

    /**
     * Los fallos que se admiten por minuto (RNF-05). No hay un límite por correo desde cualquier
     * dirección: serviría para dejar fuera a otra persona fallando a propósito.
     *
     * @return array<string, int> Máximo por clave.
     */
    private function limits(string $email, string $ip): array
    {
        return [
            'login:'.hash('sha256', Person::normalizedEmail($email).'|'.$ip) => 5,
            'login-ip:'.$ip => 30,
        ];
    }
}
