<?php

declare(strict_types=1);

namespace App\Http\Access;

use RuntimeException;

final class LoginMethods
{
    /** @param iterable<LoginMethod> $methods */
    public function __construct(private readonly iterable $methods) {}

    /** @return array<string, LoginMethod> Los métodos activados, por nombre. */
    public function active(): array
    {
        return array_intersect_key($this->all(), array_flip($this->configured()));
    }

    /** Para que la app no arranque con la entrada mal configurada. */
    public function ensureValid(): void
    {
        $configured = $this->configured();
        $unknown = array_diff($configured, array_keys($this->all()));

        if ($configured !== [] && $unknown === []) {
            return;
        }

        $problem = $configured === []
            ? 'LOGIN_METHODS no activa ningún método de entrada'
            : 'LOGIN_METHODS activa métodos que no existen: '.implode(', ', $unknown);

        throw new RuntimeException(
            "HoldBy no puede arrancar. {$problem}. Métodos disponibles: ".implode(', ', array_keys($this->all())).'. Mira .env.example.',
        );
    }

    /** @return array<string, LoginMethod> */
    private function all(): array
    {
        $all = [];

        foreach ($this->methods as $method) {
            $all[$method->name()] = $method;
        }

        return $all;
    }

    /** @return list<string> */
    private function configured(): array
    {
        /** @var list<string> $configured */
        $configured = config('holdby.login_methods');

        return $configured;
    }
}
