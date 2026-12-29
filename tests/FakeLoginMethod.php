<?php

namespace Tests;

use App\Http\Access\LoginMethod;
use Illuminate\Http\Request;

/** El segundo método de entrada, que solo existe en las pruebas (ADR 0013). */
final class FakeLoginMethod implements LoginMethod
{
    public function name(): string
    {
        return 'fake';
    }

    public function view(): string
    {
        return 'tests::fake-login';
    }

    public function identify(Request $request): string
    {
        return $request->string('email')->toString();
    }
}
