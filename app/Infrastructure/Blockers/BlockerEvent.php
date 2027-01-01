<?php

declare(strict_types=1);

namespace App\Infrastructure\Blockers;

use App\Domain\Blockers\AnswerOption;
use App\Domain\Blockers\BlockerAction;
use App\Domain\Blockers\BlockerChange;
use App\Domain\Blockers\BlockerField;
use App\Infrastructure\Access\Person;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Algo que se le hizo a un bloqueo. La base de datos no deja cambiarlo ni borrarlo.
 *
 * @phpstan-type StoredValue string|list<array{text: string, recommended: bool}>|null
 * @phpstan-type StoredChange array{field: string, before: StoredValue, after: StoredValue}
 *
 * @property int $id
 * @property int $organization_id
 * @property int $blocker_id
 * @property int $actor_id
 * @property BlockerAction $action
 * @property int $version La del bloqueo después de esto. Como la suya, sube al corregirlo.
 * @property list<StoredChange>|null $what_changed
 * @property CarbonImmutable $occurred_at
 * @property-read Person $actor
 */
final class BlockerEvent extends Model
{
    public $timestamps = false;

    protected $fillable = ['organization_id', 'blocker_id', 'actor_id', 'action', 'version', 'what_changed', 'occurred_at'];

    /** @return BelongsTo<Person, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function isCorrectionBy(Person $person): bool
    {
        return $this->action === BlockerAction::Correct && $this->actor_id === $person->id;
    }

    /** @return list<BlockerChange> Lo que cambió, si fue una corrección. */
    public function corrections(): array
    {
        return array_map(fn (array $change): BlockerChange => new BlockerChange(
            BlockerField::from($change['field']),
            self::read($change['before']),
            self::read($change['after']),
        ), $this->what_changed ?? []);
    }

    /**
     * @param  list<BlockerChange>  $changes
     * @return list<StoredChange>|null Como se guarda. Sin cambios no hay lista, tampoco vacía.
     */
    public static function stored(array $changes): ?array
    {
        return $changes === [] ? null : array_map(fn (BlockerChange $change): array => [
            'field' => $change->field->value,
            'before' => self::write($change->before),
            'after' => self::write($change->after),
        ], $changes);
    }

    /**
     * @param  string|list<AnswerOption>|null  $value
     * @return StoredValue
     */
    private static function write(string|array|null $value): string|array|null
    {
        return is_array($value)
            ? array_map(fn (AnswerOption $option): array => ['text' => $option->text, 'recommended' => $option->recommended], $value)
            : $value;
    }

    /**
     * @param  StoredValue  $value
     * @return string|list<AnswerOption>|null
     */
    private static function read(string|array|null $value): string|array|null
    {
        return is_array($value) ? array_map(fn (array $option): AnswerOption => new AnswerOption($option['text'], $option['recommended']), $value) : $value;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['action' => BlockerAction::class, 'what_changed' => 'array', 'occurred_at' => 'immutable_datetime'];
    }
}
