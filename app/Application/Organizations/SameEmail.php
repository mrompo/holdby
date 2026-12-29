<?php

declare(strict_types=1);

namespace App\Application\Organizations;

use RuntimeException;

/** El correo es el que ya tenía: no hay nada que corregir ni que apuntar. */
final class SameEmail extends RuntimeException {}
