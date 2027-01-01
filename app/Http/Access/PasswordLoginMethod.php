<?php

declare(strict_types=1);

namespace App\Http\Access;

use App\Domain\Access\SourceNetwork;
use App\Infrastructure\Access\LoginAttempts;
use App\Infrastructure\Access\Person;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class PasswordLoginMethod implements LoginMethod
{
    public const string WRONG_CREDENTIALS = 'No hemos podido entrar. Revisa el correo y la contraseña.';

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

        $attempt = LoginAttempts::reserve($this->limits($data['email'], SourceNetwork::of((string) $request->ip())));

        if ($attempt->wait > 0) {
            throw ValidationException::withMessages([
                'login' => trans_choice(
                    'Demasiados intentos. Vuelve a probar dentro de :count segundo.|Demasiados intentos. Vuelve a probar dentro de :count segundos.',
                    $attempt->wait,
                ),
            ]);
        }

        $checked = $this->matching($data['email'], $data['password']);

        if ($checked === null) {
            throw ValidationException::withMessages(['login' => self::WRONG_CREDENTIALS]);
        }

        // Entrar bien no es un fallo.
        $attempt->release();
        $request->attributes->set(self::CHECKED_PASSWORD, $checked);

        return $data['email'];
    }

    /** La huella de la cuenta con la que coincide la contraseña, o nada. */
    private function matching(string $email, string $password): ?string
    {
        // bcrypt no admite el byte nulo: al calcular falla, y al comprobar corta por él y daría por buena
        // la contraseña seguida de cualquier cosa. Se rechaza antes, igual haya cuenta o no.
        if (str_contains($password, "\0")) {
            return null;
        }

        $person = Person::findByEmail($email);
        // Sin activar la cuenta no se entra, y se responde como sin cuenta (RF-04).
        $hash = $person?->activated_at === null ? null : $person->password;

        if ($hash === null) {
            // Sin cuenta o sin contraseña se hace el mismo cálculo: si no, el tiempo diría quién tiene cuenta.
            Hash::make($password);

            return null;
        }

        return Hash::check($password, $hash) ? $hash : null;
    }

    /**
     * Los fallos que se admiten por minuto (RNF-05). No hay un límite por correo desde cualquier
     * dirección: serviría para dejar fuera a otra persona fallando a propósito.
     *
     * @return array<string, int> Máximo por clave.
     */
    private function limits(string $email, string $source): array
    {
        return [
            'login:'.hash('sha256', Person::normalizedEmail($email).'|'.$source) => 5,
            'login-ip:'.$source => 30,
        ];
    }
}
