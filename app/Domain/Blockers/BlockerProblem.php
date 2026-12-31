<?php

declare(strict_types=1);

namespace App\Domain\Blockers;

use App\Domain\Writing\TextProblem;

/** Por qué no se puede crear un bloqueo. El texto lo lee quien lo escribe, junto al campo. */
enum BlockerProblem
{
    case MissingFeature;
    case MissingText;
    case MissingAnswerType;
    case TooLongTitle;
    case TooLongText;
    case TooLongOption;
    case Unusable;
    case TooFewOptions;
    case TooManyOptions;
    case RepeatedOptions;
    case SeveralRecommended;
    case PastDeadline;

    public function message(): string
    {
        return match ($this) {
            self::MissingFeature => 'Elige la feature a la que afecta, o crea una.',
            self::MissingText => 'Falta escribir esto.',
            self::MissingAnswerType => 'Elige cómo se responde.',
            self::TooLongTitle => 'Es demasiado largo: '.NewBlocker::STOPPED_MAX_LENGTH.' caracteres como máximo.',
            self::TooLongText => 'Es demasiado largo: '.NewBlocker::TEXT_MAX_LENGTH.' caracteres como máximo.',
            self::TooLongOption => 'Es demasiado larga: '.NewBlocker::OPTION_MAX_LENGTH.' caracteres como máximo.',
            self::Unusable => 'Ese texto tiene caracteres que no se pueden usar.',
            self::TooFewOptions => 'Escribe dos opciones como mínimo. Si solo hay una, pide una respuesta libre.',
            self::TooManyOptions => 'Son demasiadas opciones: cinco como máximo.',
            self::RepeatedOptions => 'Hay dos opciones iguales. Cambia o quita una.',
            self::SeveralRecommended => 'Recomienda solo una opción, o ninguna.',
            self::PastDeadline => 'La fecha tiene que ser posterior a hoy.',
        };
    }

    public static function of(TextProblem $problem, self $tooLong): self
    {
        return match ($problem) {
            TextProblem::Missing => self::MissingText,
            TextProblem::TooLong => $tooLong,
            TextProblem::Unusable => self::Unusable,
        };
    }
}
