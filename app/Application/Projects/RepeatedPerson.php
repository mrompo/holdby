<?php

declare(strict_types=1);

namespace App\Application\Projects;

use RuntimeException;

/** Cada persona tiene un solo rol en cada proyecto. */
final class RepeatedPerson extends RuntimeException {}
