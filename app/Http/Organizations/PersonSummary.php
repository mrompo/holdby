<?php

declare(strict_types=1);

namespace App\Http\Organizations;

/** Lo que se enseña de una persona a quien la administra. */
final class PersonSummary
{
    /**
     * @param  string|null  $inactiveSince  Desde cuándo está «Sin activar», si lo está.
     * @param  string|null  $lastLink  Quién dio el último enlace y cuándo.
     * @param  bool  $linkRevoked  Su enlace se anuló al recuperar quien lo dio su cuenta, y no tiene otro.
     * @param  list<string>  $areas
     */
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $email,
        public readonly bool $administers,
        public readonly bool $deactivated,
        public readonly ?string $inactiveSince,
        public readonly ?string $lastLink,
        public readonly bool $linkRevoked,
        public readonly array $areas,
    ) {}
}
