<?php

declare(strict_types=1);

namespace App\Infrastructure\Blockers;

use App\Domain\Blockers\AnswerOption;
use App\Domain\Blockers\AnswerType;
use App\Domain\Blockers\BlockerAction;
use App\Domain\Blockers\BlockerContent;
use App\Domain\Blockers\BlockerStatus;
use App\Domain\Blockers\NewBlocker;
use App\Infrastructure\Access\Area;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Features\Feature;
use App\Infrastructure\Projects\Project;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Lo sugerido va aparte de lo que decida el líder. «version» sube con cualquier cambio y «text_version», solo
 * si cambia el texto: así nadie decide ni responde sobre algo distinto de lo que leyó.
 *
 * @property int $id
 * @property int $organization_id
 * @property int $project_id
 * @property int $feature_id
 * @property int $created_by_id
 * @property string $submission_id
 * @property BlockerStatus $status
 * @property string $stopped
 * @property string $decision
 * @property string $context
 * @property string $consequence
 * @property AnswerType $answer_type
 * @property int|null $suggested_area_id
 * @property CarbonImmutable|null $suggested_deadline
 * @property int|null $area_id La que eligió quien lo aprobó.
 * @property int|null $assignee_id A quién se espera.
 * @property string|null $summary Qué está parado, contado para toda la organización.
 * @property CarbonImmutable|null $deadline
 * @property int $version
 * @property int $text_version
 * @property CarbonImmutable $created_at
 * @property-read Project $project
 * @property-read Feature $feature
 * @property-read Person $creator
 * @property-read Area|null $suggestedArea
 * @property-read Area|null $area
 * @property-read Person|null $assignee
 * @property-read Collection<int, BlockerOption> $options
 */
final class Blocker extends Model
{
    protected $fillable = [
        'organization_id', 'project_id', 'feature_id', 'created_by_id', 'submission_id', 'status', 'stopped', 'decision',
        'context', 'consequence', 'answer_type', 'suggested_area_id', 'suggested_deadline', 'area_id', 'assignee_id', 'summary', 'deadline',
    ];

    // Como en la base de datos, para que un objeto recién creado no los tenga vacíos.
    protected $attributes = ['version' => 1, 'text_version' => 1];

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** @return BelongsTo<Feature, $this> */
    public function feature(): BelongsTo
    {
        return $this->belongsTo(Feature::class);
    }

    /** @return BelongsTo<Person, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'created_by_id');
    }

    /** @return BelongsTo<Area, $this> */
    public function suggestedArea(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    /** @return BelongsTo<Area, $this> */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    /** @return BelongsTo<Person, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    /** @return HasMany<BlockerOption, $this> */
    public function options(): HasMany
    {
        return $this->hasMany(BlockerOption::class)->orderBy('position');
    }

    /** Lo que dice ahora, para compararlo con una corrección. */
    public function content(): BlockerContent
    {
        return new BlockerContent(
            $this->feature->name,
            $this->stopped,
            $this->decision,
            $this->context,
            $this->consequence,
            array_values($this->options->map(fn (BlockerOption $option): AnswerOption => new AnswerOption($option->text, $option->is_recommended))->all()),
            $this->suggestedArea?->name,
            $this->suggested_deadline?->format('Y-m-d'),
        );
    }

    /** Si dice justo lo escrito: no hay nada que corregir. */
    public function says(NewBlocker $written): bool
    {
        return $written->featureId === $this->feature_id && $written->suggestedAreaId === $this->suggested_area_id
            && $this->content()->changesTo($written->content($this->feature->name, $this->suggestedArea?->name)) === [];
    }

    /** @return array<string, mixed> Lo escrito, por sus columnas. Las opciones van aparte. */
    public static function columns(NewBlocker $written): array
    {
        return [
            'feature_id' => $written->featureId,
            'stopped' => $written->stopped,
            'decision' => $written->decision,
            'context' => $written->context,
            'consequence' => $written->consequence,
            'answer_type' => $written->answerType,
            'suggested_area_id' => $written->suggestedAreaId,
            'suggested_deadline' => $written->suggestedDeadline,
        ];
    }

    /** @param list<AnswerOption> $options */
    public function replaceOptions(array $options): void
    {
        $this->options()->delete();

        foreach ($options as $index => $option) {
            $this->options()->create([
                'organization_id' => $this->organization_id,
                'position' => $index + 1,
                'text' => $option->text,
                'is_recommended' => $option->recommended,
            ]);
        }

        $this->unsetRelation('options');
    }

    /** La segunda barrera: el dominio decide, y aquí no se guarda un cambio de estado que no conozca (ADR 0012). */
    protected static function booted(): void
    {
        self::updating(function (self $blocker): void {
            /** @var BlockerStatus $from */
            $from = $blocker->getOriginal('status');

            if ($from !== $blocker->status && ! BlockerAction::leads($from, $blocker->status)) {
                throw new DomainException("Ninguna acción pasa un bloqueo de «{$from->label()}» a «{$blocker->status->label()}».");
            }
        });
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => BlockerStatus::class,
            'answer_type' => AnswerType::class,
            'suggested_deadline' => 'immutable_date',
            'deadline' => 'immutable_date',
            'created_at' => 'immutable_datetime',
        ];
    }
}
