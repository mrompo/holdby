<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Access\ActivateAccount;
use App\Application\Access\SignIn;
use App\Application\Access\WeakPassword;
use App\Http\Access\LandingPage;
use App\Http\Access\PasswordLoginMethod;
use App\Http\Access\PastedLink;
use App\Infrastructure\Access\ActivationLinks;
use App\Infrastructure\Access\Person;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

/** Guarda la contraseña elegida con un enlace y entra. */
final class ActivateAccountController
{
    public function __invoke(
        Request $request,
        ActivationLinks $links,
        ActivateAccount $activate,
        SignIn $signIn,
    ): RedirectResponse|Response {
        $secret = PastedLink::secret($request);
        $link = $secret === null ? null : $links->valid($secret);

        if ($secret === null || $link === null) {
            return response()->view('activation.dead', status: 404);
        }

        // Con otra cuenta abierta no se cambia nada: hay que salir antes.
        if ($request->user() !== null) {
            return response()->view('activation.signed-in', ['person' => Person::query()->findOrFail($link->person_id)], 403);
        }

        try {
            /** @var array{password: string} $data */
            $data = Validator::make($request->only('password', 'password_confirmation'), [
                'password' => ['bail', 'required', 'string'],
                'password_confirmation' => ['bail', 'required', 'same:password'],
            ], [
                'password.required' => 'Escribe una contraseña.',
                'password.string' => 'Escribe una contraseña.',
                'password_confirmation.required' => 'Repite la contraseña.',
                'password_confirmation.same' => 'Las dos contraseñas no coinciden.',
            ])->validate();

            $person = $activate->handle($secret, $data['password']);
        } catch (ValidationException $exception) {
            return $this->rejected($secret, $exception->errors());
        } catch (WeakPassword $exception) {
            return $this->rejected($secret, ['password' => $exception->problem->message()]);
        }

        // Se gastó o se sustituyó mientras se enviaba.
        if ($person === null) {
            return response()->view('activation.dead', status: 404);
        }

        // La contraseña se puede haber cambiado otra vez desde que se guardó.
        if (! $signIn->handle($person->email, $person->password)) {
            return redirect()->route('login')->withErrors(['login' => PasswordLoginMethod::WRONG_CREDENTIALS]);
        }

        return redirect()->to(LandingPage::for($person));
    }

    /**
     * El formulario otra vez, con lo que hay que corregir. En la misma respuesta: redirigir obligaría a guardar el
     * secreto en la sesión.
     *
     * @param  array<string, mixed>  $errors
     */
    private function rejected(#[SensitiveParameter] string $secret, array $errors): Response
    {
        return response(view('activation.form', ['secret' => $secret])->withErrors($errors), 422);
    }
}
