<?php

declare(strict_types=1);

namespace App\Domain\Projects;

use DomainException;

/** Un proyecto tiene un máximo de miembros (RF-01). */
final class TooManyMembers extends DomainException {}
