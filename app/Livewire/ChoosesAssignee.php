<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Domain\Blockers\Approval;
use App\Domain\Blockers\ApprovalProblem;
use App\Domain\Blockers\ApprovalRejected;
use App\Http\Organizations\OrganizationInput;
use App\Http\WrittenDate;
use DateTimeImmutable;
use InvalidArgumentException;
use Livewire\Attributes\Locked;

/**
 * Lo que se elige para aprobar un bloqueo, ya creado o al crearlo, y los nombres que ha ido teniendo su feature mientras
 * tanto (RF-06). Sus campos están en blockers/approval-fields.
 */
trait ChoosesAssignee
{
    /** Cómo se llama en la pantalla cada dato de Approval, en su orden. */
    private const array APPROVAL_FIELDS = ['areaId', 'personId', 'summary', 'deadline'];

    public string $areaId = '';

    public string $personId = '';

    public string $summary = '';

    public string $deadline = '';

    /**
     * Lo que la app puso en cada campo: lo que siga igual no lo ha elegido nadie, y cambia con lo sugerido.
     *
     * @var array{areaId: string, summary: string, deadline: string}
     */
    #[Locked]
    public array $suggested = ['areaId' => '', 'summary' => '', 'deadline' => ''];

    /** @var list<array{before: string, after: string}> */
    #[Locked]
    public array $renames = [];

    /** La persona elegida era de la otra área. */
    public function updatedAreaId(): void
    {
        $this->personId = '';
        $this->resetErrorBag(['areaId', 'personId']);
    }

    /**
     * Pone lo sugerido sin pisar lo que se haya cambiado. Con una persona elegida, su área también cuenta como elegida.
     * Dice si algún campo ha cambiado.
     */
    private function suggest(string $areaId, string $summary, string $deadline): bool
    {
        $before = $this->suggested;
        $now = ['areaId' => $this->personId === '' ? $areaId : $this->areaId, 'summary' => $summary, 'deadline' => $deadline];

        foreach ($now as $field => $value) {
            if ($this->{$field} === $this->suggested[$field]) {
                $this->{$field} = $this->suggested[$field] = $value;
            }
        }

        return $this->suggested !== $before;
    }

    /**
     * Todo lo que falta o está mal, por el nombre de cada campo. Si no hay nada, deja la aprobación en $approval.
     *
     * @return array<string, string>
     */
    private function approvalProblems(DateTimeImmutable $today, ?Approval &$approval = null): array
    {
        $approval = null;
        [$areaId, $personId] = [OrganizationInput::id($this->areaId), OrganizationInput::id($this->personId)];
        // Lo que no se entiende solo puede llegar a mano, y no existe.
        abort_if(($areaId === null && $this->areaId !== '') || ($personId === null && $this->personId !== ''), 404);

        try {
            $approval = new Approval($areaId, $personId, $this->summary, WrittenDate::read($this->deadline), $today);
        } catch (ApprovalRejected $rejected) {
            return self::approvalMessages($rejected);
        } catch (InvalidArgumentException $exception) {
            return ['deadline' => $exception->getMessage()];
        }

        return [];
    }

    /** @return array<string, string> */
    private static function approvalMessages(ApprovalRejected $rejected): array
    {
        return array_map(fn (ApprovalProblem $problem): string => $problem->message(), $rejected->problems);
    }
}
