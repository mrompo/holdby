<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Access\LoginMethods;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** La página de entrada, con los métodos activados. */
final class LoginController
{
    public function __invoke(Request $request, LoginMethods $methods): View
    {
        $email = $request->old('email');

        return view('login', [
            'methods' => $methods->active(),
            // Lo envía quien sea: una lista en lugar de un texto rompería la página.
            'email' => is_string($email) ? $email : null,
        ]);
    }
}
