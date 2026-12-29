<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Access\SignIn;
use App\Http\Access\LandingPage;
use App\Http\Access\LoginMethod;
use App\Http\Access\LoginMethods;
use App\Http\Access\PasswordLoginMethod;
use App\Infrastructure\Access\Person;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Entra con uno de los métodos y lleva a la página que se había pedido. */
final class SignInController
{
    public function __invoke(Request $request, string $method, LoginMethods $methods, SignIn $signIn): RedirectResponse
    {
        $active = $methods->active()[$method] ?? null;
        abort_if($active === null, 404);

        try {
            $email = $active->identify($request);
            $checked = $request->attributes->get(LoginMethod::CHECKED_PASSWORD);

            if (! $signIn->handle($email, is_string($checked) ? $checked : null)) {
                // Si comprobó una contraseña, la cuenta existe: ha cambiado mientras se entraba.
                throw ValidationException::withMessages([
                    'login' => is_string($checked)
                        ? PasswordLoginMethod::WRONG_CREDENTIALS
                        : 'No tienes cuenta en HoldBy. Pídesela a quien administra tu organización.',
                ]);
            }
        } catch (ValidationException $exception) {
            throw $exception->redirectTo(route('login'));
        }

        /** @var Person $person */
        $person = $request->user();

        $requested = $request->session()->pull('url.intended');

        return redirect()->to(LandingPage::after($person, is_string($requested) ? $requested : null));
    }
}
