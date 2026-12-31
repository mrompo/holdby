<?php

declare(strict_types=1);

namespace App\Domain\Projects;

use DomainException;

/** Cada persona tiene un solo rol en cada proyecto. */
final class RepeatedPerson extends DomainException {}
