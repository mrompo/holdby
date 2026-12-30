<?php

declare(strict_types=1);

namespace App\Infrastructure\Access;

use Carbon\CarbonImmutable;
use SensitiveParameter;

/** Un enlace recién dado. Es la única vez que existe entero. */
final class IssuedLink
{
    public function __construct(
        #[SensitiveParameter] public readonly string $token,
        public readonly Person $person,
        public readonly CarbonImmutable $expiresAt,
        public readonly bool $recovery,
    ) {}
}
