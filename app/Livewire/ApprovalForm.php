<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Application\Blockers\ApproveBlocker;
use App\Application\Organizations\ChangedMeanwhile;
use App\Domain\Blockers\ActionRejected;
use App\Domain\Blockers\ApprovalRejected;
use App\Domain\Blockers\BlockerAction;
use App\Http\Blockers\AssigneeChoices;
use App\Http\Blockers\BlockerAccess;
use App\Http\Blockers\BlockerChanged;
use App\Http\Blockers\HistoryEntry;
use App\Http\Organizations\OrganizationInput;
use App\Http\Organizations\OwnOrganization;
use App\Infrastructure\Access\Area;
use App\Infrastructure\Blockers\Blocker;
use App\Infrastructure\Blockers\BlockerHistory;
use App\Infrastructure\Time\Clock;
use DateTimeImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * El formulario para aprobar un bloqueo: a qué área y a quién se pregunta, qué se cuenta a la organización y hasta
 * cuándo (RF-06). De lo que vuelve del navegador no se fía: el permiso se mira en cada petición, y otra vez al guardar.
 */
final class ApprovalForm extends Component
{
    use ChoosesAssignee;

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

    /** La versión al abrir el formulario: lo que ha cambiado desde entonces sigue a la vista mientras se decide, como $renames. */
    #[Locked]
    public int $firstVersion;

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

    public function submit(ApproveBlocker $approve, BlockerAccess $access, Clock $clock): void
    {
        $this->resetErrorBag();
        $open = $this->isOpen();

        // Si ya no está por aprobar no se va a guardar nada. Puede ser el mismo envío otra vez, con otro día por medio.
        $errors = $this->approvalProblems($open ? $clock->today() : new DateTimeImmutable('0001-01-01'), $approval);

        if ($approval !== null) {
            try {
                $approve->handle(OwnOrganization::actor(request()), $this->blockerId, $this->version, $this->feature, $approval);
            } catch (ApprovalRejected $rejected) {
                $errors = self::approvalMessages($rejected);
            } catch (ChangedMeanwhile|ActionRejected) {
                throw BlockerChanged::beforeApproving($access->toDo(BlockerAction::Approve, request(), (string) $this->blockerId));
            }
        }

        if ($errors !== []) {
            // Antes que los errores, lo que ha cambiado: puede que lo que falta se rellene solo, o que haya que elegir otra cosa.
            if (! $open || $this->hasChanged()) {
                throw BlockerChanged::beforeApproving($this->blocker);
            }

            $this->showErrors($errors);

            return;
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
        $until = $open ? $this->version : $this->blocker->version;

        return view('livewire.approval-form', [
            'blocker' => $this->blocker,
            'closed' => $open ? null : BlockerChanged::closed(BlockerAction::Approve, $this->blocker),
            // Casi siempre no ha cambiado nada, y no hace falta leer el historial.
            'since' => $until === $this->firstVersion ? [] : HistoryEntry::between($history->of($this->blocker), $this->firstVersion, $until),
            'loading' => $this->loading,
            'areas' => Area::query()->where('organization_id', $this->blocker->organization_id)->orderBy('name')->pluck('name', 'id')->all(),
            'choices' => AssigneeChoices::in($this->blocker->project, OrganizationInput::id($this->areaId)),
            'suggestedTooLate' => self::isTooLate($this->blocker, $clock),
        ]);
    }

    /** Lo sugerido en el bloqueo. Dice si algún campo ha cambiado. */
    private function fillSuggested(Blocker $blocker, Clock $clock): bool
    {
        return $this->suggest((string) $blocker->suggested_area_id, $blocker->stopped, self::isTooLate($blocker, $clock) ? '' : (string) $blocker->suggested_deadline?->format('Y-m-d'));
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

    private static function isTooLate(Blocker $blocker, Clock $clock): bool
    {
        return $blocker->suggested_deadline !== null && $blocker->suggested_deadline->format('Y-m-d') <= $clock->today()->format('Y-m-d');
    }

    /** @param array<string, string> $errors */
    private function showErrors(array $errors): void
    {
        foreach ($errors as $field => $message) {
            $this->addError($field, $message);
        }

        // El foco va al primero que se ve en la pantalla.
        $this->dispatch('focus-field', id: array_values(array_intersect(self::APPROVAL_FIELDS, array_keys($errors)))[0]);
    }
}
