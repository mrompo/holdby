<?php

declare(strict_types=1);

namespace App\Domain\Access;

/** Lo que se apunta en el registro de enlaces. La base de datos admite estos mismos valores. */
enum LinkEventType: string
{
    case Given = 'given';
    case Used = 'used';
    case EmailCorrected = 'email_corrected';
    /** Anulado sin usar: al recuperar una cuenta, al quitar la administración o al desactivarla. */
    case Revoked = 'revoked';
}
