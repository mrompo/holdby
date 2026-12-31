<?php

declare(strict_types=1);

namespace App\Application\Blockers;

use RuntimeException;

/** Lo enviado dice lo mismo que el bloqueo: no hay ninguna corrección que apuntar. */
final class NothingToCorrect extends RuntimeException {}
