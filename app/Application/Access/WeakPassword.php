<?php

declare(strict_types=1);

namespace App\Application\Access;

use App\Domain\Access\PasswordProblem;
use RuntimeException;

final class WeakPassword extends RuntimeException
{
    public function __construct(public readonly PasswordProblem $problem)
    {
        parent::__construct($problem->message());
    }
}
