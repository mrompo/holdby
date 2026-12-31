<?php

declare(strict_types=1);

namespace App\Domain\Features;

/** Por qué no se puede guardar una feature. El texto lo lee quien la escribe, junto al campo. */
enum FeatureProblem
{
    case MissingName;
    case TooLongName;
    case UnusableName;
    case NotHttps;
    case TooLongUrl;

    public function message(): string
    {
        return match ($this) {
            self::MissingName => 'Escribe el nombre de la feature.',
            self::TooLongName => 'Es demasiado largo: '.FeatureDetails::NAME_MAX_LENGTH.' caracteres como máximo.',
            self::UnusableName => 'Ese texto tiene caracteres que no se pueden usar.',
            self::NotHttps => 'Escribe un enlace completo que empiece por «https://».',
            self::TooLongUrl => 'Es demasiado largo: '.FeatureDetails::URL_MAX_LENGTH.' caracteres como máximo.',
        };
    }
}
