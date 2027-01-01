<?php

declare(strict_types=1);

namespace App\Domain\Blockers;

use App\Domain\Writing\Text;
use DateTimeImmutable;

/**
 * Lo que decide quien aprueba un bloqueo (RF-06). Si existe, está completo. Que esa persona sea de esa área y
 * tenga la cuenta activada se mira al guardarlo, porque puede cambiar hasta entonces.
 */
final class Approval
{
    public const int SUMMARY_MAX_LENGTH = 200;

    public readonly int $areaId;

    /** A quién se le pregunta. */
    public readonly int $personId;

    /** Qué está parado, contado para toda la organización. */
    public readonly string $summary;

    public readonly DateTimeImmutable $deadline;

    /**
     * @param  DateTimeImmutable  $today  El día en la organización.
     *
     * @throws ApprovalRejected
     */
    public function __construct(?int $areaId, ?int $personId, string $summary, ?DateTimeImmutable $deadline, DateTimeImmutable $today)
    {
        $summaryProblem = Text::problem($summary, self::SUMMARY_MAX_LENGTH);
        $problems = array_filter([
            'areaId' => $areaId === null ? ApprovalProblem::MissingArea : null,
            'personId' => $personId === null ? ApprovalProblem::MissingPerson : null,
            'summary' => $summaryProblem === null ? null : ApprovalProblem::ofSummary($summaryProblem),
            'deadline' => match (true) {
                $deadline === null => ApprovalProblem::MissingDeadline,
                $deadline->format('Y-m-d') <= $today->format('Y-m-d') => ApprovalProblem::PastDeadline,
                default => null,
            },
        ]);

        if ($problems !== [] || $areaId === null || $personId === null || $deadline === null) {
            throw new ApprovalRejected($problems);
        }

        $this->areaId = $areaId;
        $this->personId = $personId;
        $this->summary = Text::clean($summary);
        $this->deadline = $deadline;
    }
}
