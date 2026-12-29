<?php

declare(strict_types=1);

namespace App\Application\Organizations;

use RuntimeException;

/** Lo que se quería cambiar ya no es lo que se veía: guardar pisaría el cambio de otra persona. */
final class ChangedMeanwhile extends RuntimeException {}
