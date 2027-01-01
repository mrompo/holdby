<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Application\Blockers\ApproveBlocker;
use App\Application\Organizations\ChangedMeanwhile;
use App\Domain\Blockers\ActionRejected;
use App\Domain\Blockers\Approval;
use App\Domain\Blockers\ApprovalProblem;
use App\Domain\Blockers\ApprovalRejected;
use App\Domain\Blockers\BlockerAction;
use App\Http\Blockers\AssigneeChoices;
use App\Http\Blockers\BlockerAccess;
use App\Http\Blockers\BlockerChanged;
use App\Http\Blockers\HistoryEntry;
use App\Http\Organizations\OrganizationInput;
use App\Http\Organizations\OwnOrganization;
use App\Http\WrittenDate;
use App\Infrastructure\Access\Area;
use App\Infrastructure\Blockers\Blocker;
use App\Infrastructure\Blockers\BlockerHistory;
use App\Infrastructure\Time\Clock;
use DateTimeImmutable;
use Illuminate\Contracts\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * El formulario para aprobar un bloqueo: a qué área y a quién se pregunta, qué se cuenta a la organización y hasta
 * cuándo (RF-06). De lo que vuelve del navegador no se fía: el permiso se mira en cada petición, y otra vez al guardar.
 */
final class ApprovalForm extends Component
{
    /** Cómo se llama en la pantalla cada dato de Approval, en su orden. */
    private const array FIELDS = ['areaId', 'personId', 'summary', 'deadline'];

    #[Locked]
    public int $blockerId;

    /** La versión que se ha leído: si al aprobar ya no es la última, antes se enseña qué ha cambiado (CA-82). */
    #[Locked]
    public int $version;

    /** La feature que se ha leído, y su nombre, que no cuenta en la versión. */
    #[Locked]
    public int $featureId;

    #[Locked]
    public string $feature;

    /** La versión al abrir el formulario: lo que ha cambiado desde entonces sigue a la vista mientras se decide. */
    #[Locked]
    public int $firstVersion;

    /** @var list<array{before: string, after: string}> Los nombres que ha tenido desde entonces la feature. */
    #[Locked]
    public array $renames = [];

    public string $areaId = '';

    public string $personId = '';

    public string $summary = '';

    public string $deadline = '';

    /**
     * Lo que la app puso en cada campo: lo que siga igual no lo ha elegido nadie, y cambia con el bloqueo.
     *
     * @var array{areaId: string, summary: string, deadline: string}
     */
    #[Locked]
    public array $suggested = ['areaId' => '', 'summary' => '', 'deadline' => ''];

    /** Si desde que se abrió ha cambiado solo algún campo: quien aprueba tiene que saberlo. */
    #[Locked]
    public bool $updated = false;

    /** Solo durante la petición: no viaja al navegador. */
    private Blocker $blocker;

    /** Solo en la primera respuesta, la de la página: después, el formulario ya funciona. No viaja al navegador. */
    private bool $loading = false;

    public function mount(BlockerAccess $access, Clock $clock, int $blockerId): void
    {
        $blocker = $access->toDo(BlockerAction::Approve, request(), (string) $blockerId);
        $this->blockerId = $blocker->id;
        $this->version = $this->firstVersion = $blocker->version;
        $this->featureId = $blocker->feature_id;
        $this->feature = $blocker->feature->name;
        $this->fillSuggested($blocker, $clock);
        $this->loading = true;
    }

    /** En cada petición, antes de hacer nada: quien ha dejado de liderar con el formulario abierto no sigue. */
    public function booted(BlockerAccess $access): void
    {
        $this->blocker = $access->toDo(BlockerAction::Approve, request(), (string) $this->blockerId);
    }

    /** La persona elegida era de la otra área. */
    public function updatedAreaId(): void
    {
        $this->personId = '';
        $this->resetErrorBag(['areaId', 'personId']);
    }

    public function submit(ApproveBlocker $approve, BlockerAccess $access, Clock $clock): void
    {
        $this->resetErrorBag();
        $open = $this->isOpen();

        try {
            // Si ya no está por aprobar no se va a guardar nada. Puede ser el mismo envío otra vez, con otro día por medio.
            $approval = $this->approval($open ? $clock->today() : new DateTimeImmutable('0001-01-01'));
            $approve->handle(OwnOrganization::actor(request()), $this->blockerId, $this->version, $this->feature, $approval);
        } catch (ApprovalRejected|InvalidArgumentException $exception) {
            // Antes que los errores, lo que ha cambiado: puede que lo que falta se rellene solo, o que haya que elegir otra cosa.
            if (! $open || $this->hasChanged()) {
                throw BlockerChanged::beforeApproving($this->blocker);
            }

            $this->showErrors($exception instanceof ApprovalRejected
                ? array_map(fn (ApprovalProblem $problem): string => $problem->message(), $exception->problems)
                : ['deadline' => $exception->getMessage()]);

            return;
        } catch (ChangedMeanwhile|ActionRejected) {
            throw BlockerChanged::beforeApproving($access->toDo(BlockerAction::Approve, request(), (string) $this->blockerId));
        }

        session()->flash('status', 'El bloqueo está aprobado. HoldBy todavía no avisa a nadie: díselo tú.');
        $this->redirectRoute('blockers.show', $this->blockerId);
    }

    /** Después de un 409: lo que ha cambiado cuenta como leído a partir de ahora. Lo elegido se queda, lo que nadie ha tocado se pone al día y los errores del intento anterior se van. */
    public function showChanges(Clock $clock): void
    {
        $this->resetErrorBag();
        $feature = $this->blocker->feature;

        // Si ahora es de otra feature, es una corrección, y ya sale como tal.
        if ($feature->id === $this->featureId && $feature->name !== $this->feature) {
            $this->renames[] = ['before' => $this->feature, 'after' => $feature->name];
        }

        $this->version = $this->blocker->version;
        $this->featureId = $feature->id;
        $this->feature = $feature->name;
        $this->updated = $this->fillSuggested($this->blocker, $clock) || $this->updated;
        $this->dispatch('focus-field', id: 'changes-title');
    }

    public function render(Clock $clock, BlockerHistory $history): View
    {
        $open = $this->isOpen();

        return view('livewire.approval-form', [
            'blocker' => $this->blocker,
            'closed' => $open ? null : BlockerChanged::closed(BlockerAction::Approve, $this->blocker),
            'since' => $this->since($history, $open ? $this->version : $this->blocker->version),
            'loading' => $this->loading,
            'areas' => Area::query()->where('organization_id', $this->blocker->organization_id)->orderBy('name')->pluck('name', 'id')->all(),
            'choices' => AssigneeChoices::in($this->blocker->project, OrganizationInput::id($this->areaId)),
            'suggestedTooLate' => self::isTooLate($this->blocker, $clock),
        ]);
    }

    /** Lo que se haya cambiado no se pisa. Con una persona elegida, su área también cuenta como elegida. Dice si algún campo ha cambiado. */
    private function fillSuggested(Blocker $blocker, Clock $clock): bool
    {
        $before = $this->suggested;
        $now = [
            'areaId' => $this->personId === '' ? (string) $blocker->suggested_area_id : $this->areaId,
            'summary' => $blocker->stopped,
            'deadline' => self::isTooLate($blocker, $clock) ? '' : (string) $blocker->suggested_deadline?->format('Y-m-d'),
        ];

        foreach ($now as $field => $value) {
            if ($this->{$field} === $this->suggested[$field]) {
                $this->{$field} = $this->suggested[$field] = $value;
            }
        }

        return $this->suggested !== $before;
    }

    /** Si ya no es lo que se ha leído. Al guardar se vuelve a mirar, con la fila tomada. */
    private function hasChanged(): bool
    {
        return $this->blocker->version !== $this->version || $this->blocker->feature->name !== $this->feature;
    }

    private function isOpen(): bool
    {
        return in_array($this->blocker->status, BlockerAction::Approve->origins(), true);
    }

    /** @return list<HistoryEntry> Lo que se le ha hecho desde que se abrió el formulario, hasta esa versión. */
    private function since(BlockerHistory $history, int $until): array
    {
        $entries = [];

        // Casi siempre no ha cambiado nada, y no hace falta leer el historial.
        foreach ($until === $this->firstVersion ? [] : $history->of($this->blocker) as $event) {
            if ($event->version > $this->firstVersion && $event->version <= $until) {
                $entries[] = HistoryEntry::of($event);
            }
        }

        return $entries;
    }

    private static function isTooLate(Blocker $blocker, Clock $clock): bool
    {
        return $blocker->suggested_deadline !== null && $blocker->suggested_deadline->format('Y-m-d') <= $clock->today()->format('Y-m-d');
    }

    /**
     * @throws ApprovalRejected
     * @throws InvalidArgumentException si la fecha no se entiende
     */
    private function approval(DateTimeImmutable $today): Approval
    {
        [$areaId, $personId] = [OrganizationInput::id($this->areaId), OrganizationInput::id($this->personId)];
        // Lo que no se entiende solo puede llegar a mano, y no existe.
        abort_if(($areaId === null && $this->areaId !== '') || ($personId === null && $this->personId !== ''), 404);

        return new Approval($areaId, $personId, $this->summary, WrittenDate::read($this->deadline), $today);
    }

    /** @param array<string, string> $errors */
    private function showErrors(array $errors): void
    {
        foreach ($errors as $field => $message) {
            $this->addError($field, $message);
        }

        // El foco va al primero que se ve en la pantalla.
        $this->dispatch('focus-field', id: array_values(array_intersect(self::FIELDS, array_keys($errors)))[0]);
    }
}
