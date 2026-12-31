<?php

declare(strict_types=1);

namespace App\Domain\Blockers;

/** Una de las opciones entre las que se elige, tal como se ha escrito: si vale lo dice NewBlocker. */
final class AnswerOption
{
    public function __construct(public readonly string $text, public readonly bool $recommended = false) {}
}
