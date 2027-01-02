<?php

declare(strict_types=1);

namespace App\Domain\Blockers;

use App\Domain\Writing\Text;

/** Por qué se devuelve o se descarta un bloqueo. Lo lee todo su equipo (RF-07). */
final class Reason
{
    public const int MAX_LENGTH = 2000;

    public readonly string $text;

    /** @throws ReasonRejected */
    public function __construct(string $written)
    {
        $problem = Text::problem($written, self::MAX_LENGTH, multiline: true);
        $this->text = $problem === null ? Text::clean($written) : throw new ReasonRejected($problem);
    }
}
