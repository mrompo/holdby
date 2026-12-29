<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Access\SignIn;
use App\Http\Access\LoginMethods;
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
            if (! $signIn->handle($active->identify($request))) {
                throw ValidationException::withMessages([
                    'login' => 'No tienes cuenta en HoldBy. Pídesela a quien administra tu organización.',
                ]);
            }
        } catch (ValidationException $exception) {
            throw $exception->redirectTo(route('login'));
        }

        return redirect()->intended(route('projects'));
    }
}
