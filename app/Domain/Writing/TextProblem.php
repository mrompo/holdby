<?php

declare(strict_types=1);

namespace App\Domain\Writing;

/** Por qué no vale un texto. */
enum TextProblem
{
    case Missing;
    case TooLong;
    /** Lleva algo que no es texto, como un carácter de control. */
    case Unusable;
}
