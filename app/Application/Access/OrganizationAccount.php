<?php

declare(strict_types=1);

namespace App\Application\Access;

use RuntimeException;

/** El correo es de una persona de una organización: no puede administrar además HoldBy. */
final class OrganizationAccount extends RuntimeException {}
