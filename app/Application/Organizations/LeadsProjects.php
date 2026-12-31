<?php

declare(strict_types=1);

namespace App\Application\Organizations;

use RuntimeException;

/** Sin esa persona, algún proyecto se quedaría sin quien lo lidere (CA-144). */
final class LeadsProjects extends RuntimeException
{
    /** @param list<string> $projects Los nombres de los que necesitan otro líder. */
    public function __construct(public readonly array $projects)
    {
        parent::__construct();
    }
}
