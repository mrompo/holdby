<?php

declare(strict_types=1);

namespace App\Infrastructure\Database;

use Illuminate\Database\UniqueConstraintViolationException;

final class UniqueIndex
{
    /** Si el rechazo viene de ese índice. PostgreSQL lo nombra en el mensaje del error. */
    public static function broke(UniqueConstraintViolationException $exception, string $index): bool
    {
        return str_contains($exception->getPrevious()?->getMessage() ?? '', '"'.$index.'"');
    }
}
