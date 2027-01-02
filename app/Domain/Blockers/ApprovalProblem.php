<?php

declare(strict_types=1);

namespace App\Domain\Blockers;

use App\Domain\Writing\TextProblem;

/** Por qué no se puede aprobar un bloqueo. El texto lo lee quien lo aprueba, junto al campo. */
enum ApprovalProblem
{
    case MissingArea;
    case MissingPerson;
    case MissingSummary;
    case MissingDeadline;
    case TooLongSummary;
    case Unusable;
    case PastDeadline;
    case PersonOutsideArea;
    case PersonNotActivated;

    public function message(): string
    {
        return match ($this) {
            self::MissingArea => 'Elige el área que puede responder.',
            self::MissingPerson => 'Elige a quién se le pregunta.',
            self::MissingSummary => 'Falta escribir el resumen.',
            self::MissingDeadline => 'Pon una fecha límite.',
            self::TooLongSummary => 'Es demasiado largo: '.Approval::SUMMARY_MAX_LENGTH.' caracteres como máximo.',
            self::Unusable => 'Ese texto tiene caracteres que no se pueden usar.',
            self::PastDeadline => 'La fecha tiene que ser posterior a hoy.',
            self::PersonOutsideArea => 'Esa persona no está en esta área. Elige a otra.',
            self::PersonNotActivated => 'Esa persona no tiene la cuenta activada. Elige a otra.',
        };
    }

    public static function ofSummary(TextProblem $problem): self
    {
        return match ($problem) {
            TextProblem::Missing => self::MissingSummary,
            TextProblem::TooLong => self::TooLongSummary,
            TextProblem::Unusable => self::Unusable,
        };
    }
}
