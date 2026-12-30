<?php

declare(strict_types=1);

namespace App\Application\Organizations;

use RuntimeException;

/** Sin esa persona nadie podría entrar a administrar la organización (RF-38). */
final class LastAdministrator extends RuntimeException {}
