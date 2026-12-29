<?php

declare(strict_types=1);

namespace App\Http\Access;

final class LoginMethods
{
    /** @param iterable<LoginMethod> $methods */
    public function __construct(private readonly iterable $methods) {}

    /** @return array<string, LoginMethod> Los métodos que se ofrecen, por nombre. */
    public function active(): array
    {
        $active = [];

        foreach ($this->methods as $method) {
            $active[$method->name()] = $method;
        }

        return $active;
    }
}
