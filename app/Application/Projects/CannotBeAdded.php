<?php

declare(strict_types=1);

namespace App\Application\Projects;

use RuntimeException;

/** No tiene la cuenta activada. No dice si está sin activar o desactivada: quien añade no lo ve. */
final class CannotBeAdded extends RuntimeException {}
