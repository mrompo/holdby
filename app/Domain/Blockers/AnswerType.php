<?php

declare(strict_types=1);

namespace App\Domain\Blockers;

/** Cómo se responde a un bloqueo (RF-05). La base de datos admite estos mismos valores. */
enum AnswerType: string
{
    case Options = 'options';
    case FreeText = 'free_text';
}
