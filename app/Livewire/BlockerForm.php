<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Application\Blockers\CreateBlocker;
use App\Application\Blockers\FindSentBlocker;
use App\Application\Features\CreateFeature;
use App\Application\Organizations\NameTaken;
use App\Domain\Blockers\AnswerOption;
use App\Domain\Blockers\AnswerType;
use App\Domain\Blockers\BlockerProblem;
use App\Domain\Blockers\BlockerRejected;
use App\Domain\Blockers\NewBlocker;
use App\Domain\Projects\ProjectPermission;
use App\Http\Features\FeatureForm;
use App\Http\Organizations\OrganizationInput;
use App\Http\Organizations\OwnOrganization;
use App\Http\Projects\ProjectAccess;
use App\Http\WrittenDate;
use App\Infrastructure\Access\Area;
use App\Infrastructure\Features\Feature;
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
 * El formulario de un bloqueo, en tres pasos que conservan lo escrito (RF-05).
 *
 * Su estado viaja al navegador y vuelve, y se puede cambiar por el camino: solo lleva lo que ha escrito la
 * propia persona, y de lo que vuelve no se fía. El permiso se mira en cada petición, y otra vez al guardar.
 */
final class BlockerForm extends Component
{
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

    /** @var array<array-key, mixed> */
    public array $newFeature = self::NO_FEATURE;

    /** Solo en la primera respuesta, la de la página: después, el formulario ya funciona. No viaja al navegador. */
    private bool $loading = false;

    public function mount(int $projectId): void
    {
        $this->projectId = $projectId;
        $this->submissionId = (string) Str::uuid();
        $this->loading = true;
    }

    /** En cada petición, antes de hacer nada: quien ha salido del proyecto con el formulario abierto no sigue. */
    public function booted(ProjectAccess $access): void
    {
        $access->project(request(), (string) $this->projectId, ProjectPermission::CreateBlockers);
    }

    public function next(Clock $clock): void
    {
        $this->resetErrorBag();
        $errors = array_filter($this->problems($clock), fn (string $field): bool => $this->stepOf($field) <= $this->step, ARRAY_FILTER_USE_KEY);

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

    public function submit(CreateBlocker $create, FindSentBlocker $sent, Clock $clock): void
    {
        $this->resetErrorBag();
        $errors = $this->problems($clock, $blocker);
        $created = null;

        if ($blocker !== null) {
            try {
                $created = $create->handle(OwnOrganization::actor(request()), $this->projectId, $this->submissionId, $blocker);
            } catch (BlockerRejected $rejected) {
                $errors = self::messages($rejected);
            }
        }

        // Si ya se guardó y la respuesta se perdió, lo que ahora esté mal no importa: el día ha podido cambiar.
        $created ??= $sent->handle(OwnOrganization::actor(request()), $this->submissionId);

        if ($created === null) {
            // Con algo mal en un paso anterior, se vuelve al primero que lo tenga: el día ha podido cambiar.
            $this->step = min([self::LAST_STEP, ...array_map($this->stepOf(...), array_keys($errors))]);
            $this->showErrors($errors);

            return;
        }

        session()->flash('status', $created->wasRecentlyCreated
            ? 'El bloqueo se ha enviado y queda por aprobar.'
            : 'Este bloqueo ya se había enviado, y no se ha creado otro. Comprueba que pone lo que querías.');
        $this->redirectRoute('blockers.show', $created->id);
    }

    public function render(ProjectPermissions $permissions, ProjectAccess $access): View
    {
        $project = $access->project(request(), (string) $this->projectId, ProjectPermission::CreateBlockers);

        return view('livewire.blocker-form', [
            'features' => Feature::query()
                ->where('organization_id', $project->organization_id)
                ->where('project_id', $project->id)
                ->orderBy('name')->pluck('name', 'id')->all(),
            'areas' => Area::query()->where('organization_id', $project->organization_id)->orderBy('name')->pluck('name', 'id')->all(),
            'canCreateFeatures' => $permissions->allows(OwnOrganization::actor(request()), $project, ProjectPermission::CreateFeatures),
            'loading' => $this->loading,
            'answerOptions' => $this->answerOptions(),
            'deadline' => $this->step === self::LAST_STEP ? $this->deadline() : null,
        ]);
    }

    /**
     * Todo lo que falta o está mal, por el nombre de cada campo. Si no hay nada, deja el bloqueo en $blocker.
     *
     * @return array<string, string>
     */
    private function problems(Clock $clock, ?NewBlocker &$blocker = null): array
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
                $clock->today(),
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
    private function deadline(): ?DateTimeImmutable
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
        return in_array(Str::before($field, '.'), self::STEPS[1], true) ? 1 : 2;
    }

    private function goTo(int $step): void
    {
        $this->step = $step;
        $this->focus('step-title');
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
                ...array_map(fn (int $index): string => "options.{$index}", range(0, NewBlocker::MAX_OPTIONS)), 'options', 'suggestedDeadline'],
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
