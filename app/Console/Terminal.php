<?php

declare(strict_types=1);

namespace App\Console;

/** Lo que la consola necesita saber de dónde se está escribiendo. */
interface Terminal
{
    /** Si hay un terminal, lo escrito se puede ocultar. */
    public function canHideInput(): bool;
}
