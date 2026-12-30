<?php

declare(strict_types=1);

namespace App\Application\Organizations;

use RuntimeException;

/** Solo se vuelve a activar una cuenta desactivada. */
final class AccountNotDeactivated extends RuntimeException {}
