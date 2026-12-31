<?php

declare(strict_types=1);

namespace App\Http\Features;

use App\Domain\Features\FeatureDetails;
use App\Domain\Features\FeatureRejected;
use App\Http\WrittenDate;
use App\Infrastructure\Features\Feature;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/** Lo escrito en el formulario de una feature, tal cual, valga o no. */
final class FeatureForm
{
    public const string NAME_TAKEN = 'Ya hay una feature con ese nombre en este proyecto.';

    /** Cómo se llama en el formulario cada dato de FeatureDetails. */
    private const array FIELDS = ['name' => 'name', 'taskUrl' => 'task_url'];

    public function __construct(
        public readonly string $name = '',
        public readonly string $targetDate = '',
        public readonly string $taskUrl = '',
    ) {}

    public static function of(Feature $feature): self
    {
        return new self($feature->name, $feature->target_date?->format('Y-m-d') ?? '', $feature->task_url ?? '');
    }

    /** @param string $prefix «current_» para lo que se veía al abrirlo. */
    public static function sent(Request $request, string $prefix = ''): self
    {
        return self::from(fn (string $field): mixed => $request->input($prefix.$field));
    }

    /** Lo que se había escrito, si se acaba de rechazar. */
    public static function old(Request $request, string $prefix = ''): ?self
    {
        return $request->old() === [] ? null : self::from(fn (string $field): mixed => $request->old($prefix.$field));
    }

    /** @param array<array-key, mixed> $data */
    public static function fromArray(array $data): self
    {
        return self::from(fn (string $field): mixed => $data[$field] ?? null);
    }

    /** @throws ValidationException con todos los errores de una vez, por el nombre de cada campo */
    public function details(): FeatureDetails
    {
        $errors = [];
        $date = null;

        try {
            $date = WrittenDate::read($this->targetDate);
        } catch (InvalidArgumentException $exception) {
            $errors['target_date'] = $exception->getMessage();
        }

        try {
            $details = new FeatureDetails($this->name, $date, $this->taskUrl);
        } catch (FeatureRejected $rejected) {
            foreach ($rejected->problems as $datum => $problem) {
                $errors[self::FIELDS[$datum]] = $problem->message();
            }
        }

        return $errors === [] && isset($details) ? $details : throw ValidationException::withMessages($errors);
    }

    /** @param callable(string): mixed $read Solo a mano puede llegar algo que no sea un texto: cuenta como vacío. */
    private static function from(callable $read): self
    {
        $text = function (string $field) use ($read): string {
            $value = $read($field);

            return is_string($value) ? $value : '';
        };

        return new self($text('name'), $text('target_date'), $text('task_url'));
    }
}
