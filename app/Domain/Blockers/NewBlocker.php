<?php

declare(strict_types=1);

namespace App\Domain\Blockers;

use App\Domain\Writing\Text;
use DateTimeImmutable;

/**
 * Lo que se cuenta al crear un bloqueo (RF-05), y otra vez entero al corregirlo (RF-08). Si existe, está
 * completo. Que el contexto sea suficiente no lo juzga la app: lo hace el líder, que puede devolverlo.
 */
final class NewBlocker
{
    public const int STOPPED_MAX_LENGTH = 120;

    public const int TEXT_MAX_LENGTH = 2000;

    public const int OPTION_MAX_LENGTH = 200;

    public const int MIN_OPTIONS = 2;

    public const int MAX_OPTIONS = 5;

    public readonly int $featureId;

    /** Qué está parado. */
    public readonly string $stopped;

    /** Qué hay que decidir. */
    public readonly string $decision;

    /** Qué necesita saber quien responde. */
    public readonly string $context;

    /** Qué pasa si no llega. */
    public readonly string $consequence;

    public readonly AnswerType $answerType;

    /** @var list<AnswerOption> Vacía si se responde con texto. */
    public readonly array $options;

    /**
     * @param  list<AnswerOption>  $options  Con una respuesta libre no cuentan.
     * @param  int|null  $suggestedAreaId  Lo sugerido no elige a nadie ni empieza ningún plazo.
     * @param  DateTimeImmutable  $today  El día en la organización.
     *
     * @throws BlockerRejected
     */
    public function __construct(
        ?int $featureId,
        string $stopped,
        string $decision,
        string $context,
        string $consequence,
        ?AnswerType $answerType,
        array $options,
        public readonly ?int $suggestedAreaId,
        public readonly ?DateTimeImmutable $suggestedDeadline,
        DateTimeImmutable $today,
    ) {
        $options = $answerType === AnswerType::Options ? $options : [];
        $problems = array_filter([
            'featureId' => $featureId === null ? BlockerProblem::MissingFeature : null,
            'stopped' => self::textProblem($stopped, self::STOPPED_MAX_LENGTH, BlockerProblem::TooLongTitle),
            'decision' => self::textProblem($decision, self::TEXT_MAX_LENGTH, BlockerProblem::TooLongText, multiline: true),
            'context' => self::textProblem($context, self::TEXT_MAX_LENGTH, BlockerProblem::TooLongText, multiline: true),
            'consequence' => self::textProblem($consequence, self::TEXT_MAX_LENGTH, BlockerProblem::TooLongText, multiline: true),
            'answerType' => $answerType === null ? BlockerProblem::MissingAnswerType : null,
            ...($answerType === AnswerType::Options ? self::optionProblems($options) : []),
            'suggestedDeadline' => $suggestedDeadline !== null && $suggestedDeadline->format('Y-m-d') <= $today->format('Y-m-d')
                ? BlockerProblem::PastDeadline
                : null,
        ]);

        if ($problems !== [] || $featureId === null || $answerType === null) {
            throw new BlockerRejected($problems);
        }

        $this->featureId = $featureId;
        $this->stopped = Text::clean($stopped);
        $this->decision = Text::clean($decision);
        $this->context = Text::clean($context);
        $this->consequence = Text::clean($consequence);
        $this->answerType = $answerType;
        $this->options = array_map(
            fn (AnswerOption $option): AnswerOption => new AnswerOption(Text::clean($option->text), $option->recommended),
            $options,
        );
    }

    /** Lo mismo, para compararlo con lo que dice un bloqueo. Los nombres son los de su feature y su área. */
    public function content(string $featureName, ?string $suggestedAreaName): BlockerContent
    {
        return new BlockerContent(
            $featureName,
            $this->stopped,
            $this->decision,
            $this->context,
            $this->consequence,
            $this->options,
            $suggestedAreaName,
            $this->suggestedDeadline?->format('Y-m-d'),
        );
    }

    /**
     * @param  list<AnswerOption>  $options
     * @return array<string, BlockerProblem|null>
     */
    private static function optionProblems(array $options): array
    {
        $problems = [];
        $written = [];

        foreach ($options as $index => $option) {
            $problems["options.{$index}"] = self::textProblem($option->text, self::OPTION_MAX_LENGTH, BlockerProblem::TooLongOption);
            $read = Text::readAs($option->text);
            // Una opción que solo lleva signos se compara por ellos.
            $written[] = $read === '' ? Text::readAs($option->text, withSigns: true) : $read;
        }

        $written = array_filter($written, fn (string $text): bool => $text !== '');

        $problems['options'] = match (true) {
            count($options) < self::MIN_OPTIONS => BlockerProblem::TooFewOptions,
            count($options) > self::MAX_OPTIONS => BlockerProblem::TooManyOptions,
            count(array_unique($written)) !== count($written) => BlockerProblem::RepeatedOptions,
            count(array_filter($options, fn (AnswerOption $option): bool => $option->recommended)) > 1 => BlockerProblem::SeveralRecommended,
            default => null,
        };

        return $problems;
    }

    private static function textProblem(string $text, int $maxLength, BlockerProblem $tooLong, bool $multiline = false): ?BlockerProblem
    {
        $problem = Text::problem($text, $maxLength, $multiline);

        return $problem === null ? null : BlockerProblem::of($problem, $tooLong);
    }
}
