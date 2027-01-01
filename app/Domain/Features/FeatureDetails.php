<?php

declare(strict_types=1);

namespace App\Domain\Features;

use App\Domain\Writing\Text;
use App\Domain\Writing\TextProblem;
use DateTimeImmutable;

/** Lo que se sabe de una feature (RF-03): solo el nombre es obligatorio. */
final class FeatureDetails
{
    public const int NAME_MAX_LENGTH = 512;

    public const int URL_MAX_LENGTH = 2048;

    public readonly string $name;

    /** El enlace a la herramienta de tareas. */
    public readonly ?string $taskUrl;

    /** @throws FeatureRejected */
    public function __construct(string $name, public readonly ?DateTimeImmutable $targetDate = null, ?string $taskUrl = null)
    {
        $url = Text::trim($taskUrl ?? '');
        $problems = array_filter([
            'name' => match (Text::problem($name, self::NAME_MAX_LENGTH)) {
                // Dos nombres que al compararse quedan vacíos no se distinguirían.
                null => Text::readAs($name) === '' ? FeatureProblem::MissingName : null,
                TextProblem::Missing => FeatureProblem::MissingName,
                TextProblem::TooLong => FeatureProblem::TooLongName,
                TextProblem::Unusable => FeatureProblem::UnusableName,
            },
            'taskUrl' => match (true) {
                $url === '' => null,
                mb_strlen($url) > self::URL_MAX_LENGTH => FeatureProblem::TooLongUrl,
                // Cualquier otro esquema, como «javascript:», se ejecutaría al pulsarlo.
                preg_match('#\Ahttps://[^\s\p{Cc}/?\#]+[^\s\p{Cc}]*\z#u', $url) !== 1 => FeatureProblem::NotHttps,
                default => null,
            },
        ]);

        if ($problems !== []) {
            throw new FeatureRejected($problems);
        }

        $this->name = Text::clean($name);
        $this->taskUrl = $url === '' ? null : $url;
    }

    public function equals(self $other): bool
    {
        return $this->name === $other->name
            && $this->taskUrl === $other->taskUrl
            && $this->targetDate?->format('Y-m-d') === $other->targetDate?->format('Y-m-d');
    }
}
