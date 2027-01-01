<?php

declare(strict_types=1);

namespace App\Application\Organizations;

use RuntimeException;

/** La cuenta está desactivada: antes hay que volver a activarla. */
final class AccountDeactivated extends RuntimeException
{
    /** @param int|null $personId De quién es, cuando se han elegido varias personas. */
    public function __construct(public readonly ?int $personId = null)
    {
        parent::__construct();
    }
}
