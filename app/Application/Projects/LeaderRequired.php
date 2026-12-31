<?php

declare(strict_types=1);

namespace App\Application\Projects;

use RuntimeException;

/** Un proyecto siempre tiene quien lo lidere. */
final class LeaderRequired extends RuntimeException {}
