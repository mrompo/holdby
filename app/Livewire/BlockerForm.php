<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Application\Blockers\CorrectBlocker;
use App\Application\Blockers\CreateBlocker;
use App\Application\Blockers\FindSentBlocker;
use App\Application\Blockers\NothingToCorrect;
use App\Application\Features\CreateFeature;
use App\Application\Organizations\ChangedMeanwhile;
use App\Application\Organizations\NameTaken;
use App\Domain\Blockers\ActionRejected;
use App\Domain\Blockers\AnswerOption;
use App\Domain\Blockers\AnswerType;
use App\Domain\Blockers\Approval;
use App\Domain\Blockers\ApprovalRejected;
use App\Domain\Blockers\BlockerAction;
use App\Domain\Blockers\BlockerProblem;
use App\Domain\Blockers\BlockerRejected;
use App\Domain\Blockers\BlockerStatus;
use App\Domain\Blockers\NewBlocker;
use App\Domain\Projects\ProjectPermission;
use App\Http\Blockers\AssigneeChoices;
use App\Http\Blockers\BlockerAccess;
use App\Http\Blockers\BlockerChanged;
use App\Http\Features\FeatureForm;
use App\Http\Organizations\OrganizationInput;
use App\Http\Organizations\OwnOrganization;
use App\Http\Projects\ProjectAccess;
use App\Http\WrittenDate;
use App\Infrastructure\Access\Area;
use App\Infrastructure\Blockers\Blocker;
use App\Infrastructure\Blockers\BlockerHistory;
use App\Infrastructure\Blockers\BlockerOption;
use App\Infrastructure\Features\Feature;
use App\Infrastructure\Projects\Project;
use App\Infrastructure\Projects\ProjectPermissions;
use App\Infrastructure\Time\Clock;
use DateTimeImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * El formulario para crear un bloqueo o corregirlo, en tres pasos que conservan lo escrito (RF-05, RF-08).
 *
 * Su estado viaja al navegador y vuelve, y se puede cambiar por el camino: solo lleva lo que esa persona
 * escribe o, al corregir, ya puede leer, y de lo que vuelve no se fía. El permiso se mira en cada petición, y otra vez al guardar.
 */
final class BlockerForm extends Component
{
    use ChoosesAssignee;

    /** Los datos de cada paso, con su nombre en NewBlocker. El tercero los enseña todos. */
    private const array STEPS = [
        1 => ['featureId', 'stopped', 'consequence'],
        2 => ['decision', 'context', 'answerType', 'options', 'suggestedAreaId', 'suggestedDeadline'],
    ];

    private const int LAST_STEP = 3;

    private const array NO_FEATURE = ['name' => '', 'target_date' => '', 'task_url' => ''];

    private const array NO_OPTION = ['text' => '', 'recommended' => false];

    #[Locked]
    public int $projectId;

    /** El que se corrige. Sin él, se crea uno. */
    #[Locked]
    public ?int $blockerId = null;

    /** La versión que se leyó al abrirlo: si al guardar ya no es la última, no se pisa la de otra persona. */
    #[Locked]
    public int $version = 0;

    /** El mismo en todos los envíos de este formulario: así el segundo no crea otro bloqueo. */
    #[Locked]
    public string $submissionId;

    #[Locked]
    public int $step = 1;

    #[Locked]
    public bool $creatingFeature = false;

    public string $featureId = '';

    public string $stopped = '';

    public string $consequence = '';

    public string $decision = '';

    public string $context = '';

    public string $answerType = '';

    /** @var array<array-key, mixed> */
    public array $options = [self::NO_OPTION, self::NO_OPTION];

    public string $suggestedAreaId = '';

    public string $suggestedDeadline = '';

    /** Quien puede aprobarlo lo pide al crearlo. Empieza sin marcar. */
    public bool $approveNow = false;

    /** Cómo se llamaba la feature al llegar al último paso. Se hace pública al aprobarlo, así que no puede ser otro. */
    #[Locked]
    public string $seenFeature = '';

    /**
     * Lo que la app puso al aprobar: lo que siga igual no lo ha elegido nadie, y cambia con lo sugerido.
     *
     * @var array{areaId: string, summary: string, deadline: string}
     */
    #[Locked]
    public array $suggested = ['areaId' => '', 'summary' => '', 'deadline' => ''];

    /** @var array<array-key, mixed> */
    public array $newFeature = self::NO_FEATURE;

    /** Solo durante la petición: no viaja al navegador. */
    private Project $project;

    /** Solo en la primera respuesta, la de la página: después, el formulario ya funciona. No viaja al navegador. */
    private bool $loading = false;

    public function mount(BlockerAccess $access, int $projectId, ?int $blockerId = null): void
    {
        $this->projectId = $projectId;
        $this->submissionId = (string) Str::uuid();
        $this->loading = true;

        if ($blockerId !== null) {
            $this->open($access->toDo(BlockerAction::Correct, request(), (string) $blockerId));
        }
    }

    /** En cada petición, antes de hacer nada: quien ha salido del proyecto con el formulario abierto no sigue. */
    public function booted(ProjectAccess $projects, BlockerAccess $blockers): void
    {
        $this->project = $this->blockerId === null
            ? $projects->project(request(), (string) $this->projectId, ProjectPermission::CreateBlockers)
            : $blockers->toDo(BlockerAction::Correct, request(), (string) $this->blockerId)->project;
    }

    public function next(Clock $clock): void
    {
        $this->resetErrorBag();
        $errors = array_filter($this->problems($clock->today()), fn (string $field): bool => $this->stepOf($field) <= $this->step, ARRAY_FILTER_USE_KEY);

        if ($errors !== []) {
            $this->showErrors($errors);

            return;
        }

        $this->goTo(min($this->step + 1, self::LAST_STEP));
    }

    /** Vuelve a un paso anterior, con todo lo escrito. */
    public function back(int $step): void
    {
        $this->resetErrorBag();
        $this->goTo(max(1, min($step, $this->step)));
    }

    public function addOption(): void
    {
        if (count($this->options) < NewBlocker::MAX_OPTIONS) {
            $this->options[] = self::NO_OPTION;
            $this->focus('option-'.array_key_last($this->options));
        }
    }

    public function removeOption(int $index): void
    {
        if (count($this->options) > NewBlocker::MIN_OPTIONS) {
            unset($this->options[$index]);
            $this->options = array_values($this->options);
            // Los errores van por posición, y las de después han cambiado de sitio.
            $this->resetErrorBag();
            // A ningún campo ni botón: quien sigue tecleando escribiría en otra opción o pulsaría.
            $this->focus('options');
        }
    }

    public function startFeature(): void
    {
        $this->creatingFeature = true;
        $this->focus('newFeature-name');
    }

    public function cancelFeature(): void
    {
        $this->creatingFeature = false;
        $this->newFeature = self::NO_FEATURE;
        $this->resetErrorBag();
        $this->focus('featureId');
    }

    /** Crea una feature sin salir del formulario, y la deja elegida (RF-03). */
    public function createFeature(CreateFeature $create): void
    {
        $this->resetErrorBag();

        try {
            $feature = $create->handle(OwnOrganization::actor(request()), $this->projectId, FeatureForm::fromArray($this->newFeature)->details());
        } catch (NameTaken) {
            $this->showErrors(['newFeature.name' => FeatureForm::NAME_TAKEN]);

            return;
        } catch (ValidationException $exception) {
            $errors = [];

            foreach ($exception->errors() as $field => $messages) {
                $errors["newFeature.{$field}"] = $messages[0];
            }

            $this->showErrors($errors);

            return;
        }

        $this->featureId = (string) $feature->id;
        $this->creatingFeature = false;
        $this->newFeature = self::NO_FEATURE;
        $this->focus('featureId');
    }

    /** Al pedir aprobarlo, lo sugerido aparece ya puesto. */
    public function updatedApproveNow(): void
    {
        $this->fillSuggested();
    }

    /** Después de un 409 al crearlo aprobado: el nombre nuevo de la feature cuenta como leído a partir de ahora. */
    public function showChanges(): void
    {
        $this->resetErrorBag();
        $now = $this->featureName();

        if ($now !== $this->seenFeature) {
            $this->renames[] = ['before' => $this->seenFeature, 'after' => $now];
            $this->seenFeature = $now;
        }

        $this->focus('changes-title');
    }

    public function submit(CreateBlocker $create, FindSentBlocker $sent, CorrectBlocker $correct, BlockerAccess $access, ProjectAccess $projects, Clock $clock): void
    {
        $this->resetErrorBag();
        $errors = $this->problems($clock->today(), $blocker);
        $approval = null;

        if ($this->blockerId === null && $this->approveNow) {
            // Sin permiso se responde lo mismo, falte algo o no.
            $projects->project(request(), (string) $this->projectId, ProjectPermission::ApproveBlockers);
            $errors = [...$errors, ...$this->approvalProblems($clock->today(), $approval)];
            $blocker = $approval === null ? null : $blocker;
        }

        if ($blocker === null && $this->blockerId !== null) {
            // La fecha ha podido pasar mientras tanto, y solo importa si se va a guardar algo. Si el bloqueo ya no está como
            // se leyó, o si no se ha cambiado nada, solo queda decirlo.
            $this->problems(new DateTimeImmutable('0001-01-01'), $undated);
            $now = $access->toDo(BlockerAction::Correct, request(), (string) $this->blockerId);
            $blocker = $undated !== null && ($now->version !== $this->version || $now->says($undated)) ? $undated : null;
        }

        if ($blocker !== null) {
            try {
                $this->blockerId === null ? $this->create($create, $sent, $blocker, $approval) : $this->correct($correct, $this->blockerId, $blocker);

                return;
            } catch (BlockerRejected $rejected) {
                $errors = self::messages($rejected);
            } catch (ApprovalRejected $rejected) {
                $errors = self::approvalMessages($rejected);
            } catch (NothingToCorrect) {
                $errors = ['unchanged' => 'No has cambiado nada, así que no hay nada que enviar.'];
            }
        }

        // Si ya se guardó y la respuesta se perdió, lo que ahora esté mal no importa: el día ha podido cambiar.
        $created = $this->blockerId === null ? $sent->handle(OwnOrganization::actor(request()), $this->submissionId) : null;

        if ($created !== null) {
            $this->goToCreated($created);

            return;
        }

        // Con algo mal en un paso anterior, se vuelve al primero que lo tenga: el día ha podido cambiar.
        $this->step = min([self::LAST_STEP, ...array_map($this->stepOf(...), array_keys($errors))]);
        $this->showErrors($errors);
    }

    public function render(ProjectPermissions $permissions): View
    {
        $person = OwnOrganization::actor(request());
        // Lo que se elige al aprobar enseña a las personas de un área: solo a quien puede.
        $canApprove = $this->blockerId === null && $this->step === self::LAST_STEP && $permissions->allows($person, $this->project, ProjectPermission::ApproveBlockers);

        // Quien ya no puede se queda sin la casilla: si siguiera marcada, no podría ni quitarla ni enviarlo por aprobar.
        $this->approveNow = $this->approveNow && ($canApprove || $this->step !== self::LAST_STEP);

        return view('livewire.blocker-form', [
            'features' => Feature::query()
                ->where('organization_id', $this->project->organization_id)
                ->where('project_id', $this->project->id)
                ->orderBy('name')->pluck('name', 'id')->all(),
            'areas' => Area::query()->where('organization_id', $this->project->organization_id)->orderBy('name')->pluck('name', 'id')->all(),
            'canCreateFeatures' => $permissions->allows($person, $this->project, ProjectPermission::CreateFeatures),
            'loading' => $this->loading,
            'answerOptions' => $this->answerOptions(),
            'suggestedDay' => $this->step === self::LAST_STEP ? $this->suggestedDay() : null,
            'canApprove' => $canApprove,
            'choices' => $canApprove && $this->approveNow ? AssigneeChoices::in($this->project, OrganizationInput::id($this->areaId)) : null,
        ]);
    }

    private function create(CreateBlocker $create, FindSentBlocker $sent, NewBlocker $written, ?Approval $approval): void
    {
        $person = OwnOrganization::actor(request());

        try {
            $created = $create->handle($person, $this->projectId, $this->submissionId, $written, $approval, $this->seenFeature);
        } catch (ChangedMeanwhile) {
            // Si ya se guardó y la respuesta se perdió, da igual cómo se llame ahora.
            $created = $sent->handle($person, $this->submissionId) ?? throw BlockerChanged::beforeCreating();
        }

        $this->goToCreated($created);
    }

    private function featureName(): string
    {
        return Feature::query()->where('organization_id', $this->project->organization_id)->where('project_id', $this->project->id)
            ->find(OrganizationInput::id($this->featureId))->name ?? '';
    }

    /** Lleva al bloqueo que ha creado este envío, ahora o antes. */
    private function goToCreated(Blocker $created): void
    {
        session()->flash('status', match (true) {
            $created->wasRecentlyCreated && $created->status === BlockerStatus::Waiting => 'El bloqueo está creado y aprobado. HoldBy todavía no avisa a nadie: díselo tú.',
            $created->wasRecentlyCreated => 'El bloqueo se ha enviado y queda por aprobar.',
            default => 'Este bloqueo ya se había enviado, y no se ha creado otro. Comprueba que pone lo que querías.',
        });
        $this->redirectRoute('blockers.show', $created->id);
    }

    private function correct(CorrectBlocker $correct, int $blockerId, NewBlocker $written): void
    {
        try {
            $correct->handle(OwnOrganization::actor(request()), $blockerId, $this->version, $written);
        } catch (ChangedMeanwhile|ActionRejected) {
            $now = app(BlockerAccess::class)->toDo(BlockerAction::Correct, request(), (string) $blockerId);

            throw BlockerChanged::meanwhile(OwnOrganization::actor(request()), $now, app(BlockerHistory::class)->last($now));
        }

        session()->flash('status', 'La corrección se ha guardado y el bloqueo queda por aprobar.');
        $this->redirectRoute('blockers.show', $blockerId);
    }

    /** Rellena el formulario con lo que pone ahora el bloqueo. */
    private function open(Blocker $blocker): void
    {
        $options = $blocker->options->map(fn (BlockerOption $option): array => ['text' => $option->text, 'recommended' => $option->is_recommended])->all();

        $this->blockerId = $blocker->id;
        $this->version = $blocker->version;
        $this->projectId = $blocker->project_id;
        $this->featureId = (string) $blocker->feature_id;
        $this->stopped = $blocker->stopped;
        $this->consequence = $blocker->consequence;
        $this->decision = $blocker->decision;
        $this->context = $blocker->context;
        $this->answerType = $blocker->answer_type->value;
        $this->options = $options === [] ? $this->options : $options;
        $this->suggestedAreaId = (string) $blocker->suggested_area_id;
        $this->suggestedDeadline = (string) $blocker->suggested_deadline?->format('Y-m-d');
    }

    /**
     * Todo lo que falta o está mal, por el nombre de cada campo. Si no hay nada, deja el bloqueo en $blocker.
     *
     * @return array<string, string>
     */
    private function problems(DateTimeImmutable $today, ?NewBlocker &$blocker = null): array
    {
        $blocker = null;
        $errors = [];
        $deadline = null;
        $areaId = OrganizationInput::id($this->suggestedAreaId);
        // Un área que no se entiende solo puede llegar a mano, y no existe.
        abort_if($areaId === null && $this->suggestedAreaId !== '', 404);

        try {
            $deadline = WrittenDate::read($this->suggestedDeadline);
        } catch (InvalidArgumentException $exception) {
            $errors['suggestedDeadline'] = $exception->getMessage();
        }

        try {
            $written = new NewBlocker(
                OrganizationInput::id($this->featureId),
                $this->stopped,
                $this->decision,
                $this->context,
                $this->consequence,
                AnswerType::tryFrom($this->answerType),
                $this->answerOptions(),
                $areaId,
                $deadline,
                $today,
            );
        } catch (BlockerRejected $rejected) {
            return [...$errors, ...self::messages($rejected)];
        }

        if ($errors === []) {
            $blocker = $written;
        }

        return $errors;
    }

    /** @return array<string, string> */
    private static function messages(BlockerRejected $rejected): array
    {
        return array_map(fn (BlockerProblem $problem): string => $problem->message(), $rejected->problems);
    }

    /** La fecha del resumen. Solo a mano puede llegar ahí una que no se entienda, y se rechaza al enviar. */
    private function suggestedDay(): ?DateTimeImmutable
    {
        try {
            return WrittenDate::read($this->suggestedDeadline);
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    /** @return list<AnswerOption> Solo a mano puede llegar algo que no sea una opción: cuenta como vacía. */
    private function answerOptions(): array
    {
        return array_map(function (mixed $option): AnswerOption {
            $text = is_array($option) ? $option['text'] ?? '' : '';

            return new AnswerOption(is_string($text) ? $text : '', is_array($option) && ($option['recommended'] ?? false) === true);
        }, array_values($this->options));
    }

    private function stepOf(string $field): int
    {
        // «options.0» es de las opciones.
        return match (true) {
            $field === 'unchanged', in_array($field, self::APPROVAL_FIELDS, true) => self::LAST_STEP,
            in_array(Str::before($field, '.'), self::STEPS[1], true) => 1,
            default => 2,
        };
    }

    private function goTo(int $step): void
    {
        if ($step === self::LAST_STEP && $this->step !== $step) {
            $this->seenFeature = $this->featureName();
            $this->renames = [];
            $this->fillSuggested();
        }

        $this->step = $step;
        $this->focus('step-title');
    }

    /** Lo que ya se hubiera elegido no se pierde. Con una persona elegida, su área también cuenta como elegida. */
    private function fillSuggested(): void
    {
        if (! $this->approveNow) {
            return;
        }

        $now = ['areaId' => $this->personId === '' ? $this->suggestedAreaId : $this->areaId, 'summary' => $this->stopped, 'deadline' => $this->suggestedDeadline];

        foreach ($now as $field => $value) {
            if ($this->{$field} === $this->suggested[$field]) {
                $this->{$field} = $this->suggested[$field] = $value;
            }
        }
    }

    /** @param array<string, string> $errors */
    private function showErrors(array $errors): void
    {
        foreach ($errors as $field => $message) {
            $this->addError($field, $message);
        }

        // El foco va al primero que se ve en la pantalla.
        $shown = array_values(array_intersect(
            ['newFeature.name', 'newFeature.target_date', 'newFeature.task_url', 'featureId', 'stopped', 'consequence', 'decision', 'context', 'answerType',
                ...array_map(fn (int $index): string => "options.{$index}", range(0, NewBlocker::MAX_OPTIONS)), 'options', 'suggestedDeadline', ...self::APPROVAL_FIELDS],
            array_keys($errors),
        ));
        $this->focus(match ($shown[0] ?? 'step-title') {
            'answerType' => 'answerType-options',
            'options' => 'option-0',
            default => str_replace(['options.', '.'], ['option-', '-'], $shown[0] ?? 'step-title'),
        });
    }

    private function focus(string $id): void
    {
        $this->dispatch('focus-field', id: $id);
    }
}
