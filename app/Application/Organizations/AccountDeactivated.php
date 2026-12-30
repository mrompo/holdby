<?php

declare(strict_types=1);

namespace App\Application\Organizations;

use RuntimeException;

/** La cuenta está desactivada: antes hay que volver a activarla. */
final class AccountDeactivated extends RuntimeException {}
