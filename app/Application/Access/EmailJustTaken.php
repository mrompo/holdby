<?php

declare(strict_types=1);

namespace App\Application\Access;

use RuntimeException;

/** Otra ejecución guardó ese correo mientras se creaba la cuenta. */
final class EmailJustTaken extends RuntimeException {}
