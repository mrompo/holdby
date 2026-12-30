<?php

declare(strict_types=1);

namespace App\Console;

/** La entrada del proceso. Con «docker exec -i» o «compose exec -T» no es un terminal. */
final class SystemTerminal implements Terminal
{
    /** @param resource $input */
    public function __construct(private readonly mixed $input = STDIN) {}

    public function canHideInput(): bool
    {
        return stream_isatty($this->input);
    }
}
