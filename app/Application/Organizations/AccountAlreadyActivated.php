<?php

declare(strict_types=1);

namespace App\Application\Organizations;

use RuntimeException;

/** La cuenta se activó alguna vez: cambiar su correo pasaría su historial a otra dirección. */
final class AccountAlreadyActivated extends RuntimeException {}
