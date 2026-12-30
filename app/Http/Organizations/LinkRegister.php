<?php

declare(strict_types=1);

namespace App\Http\Organizations;

use App\Domain\Access\LinkEventType;
use App\Http\LocalTime;
use App\Infrastructure\Access\Area;
use App\Infrastructure\Access\LinkEvent;
use App\Infrastructure\Access\Person;
use Illuminate\Database\Eloquent\Collection;

/** Lee las personas de una organización y lo que dice de ellas su registro de enlaces (RF-04). */
final class LinkRegister
{
    /**
     * @param  Collection<int, Person>  $people  De una misma organización.
     * @return list<PersonSummary>
     */
    public static function summaries(Collection $people): array
    {
        $people->loadMissing('areas');
        $last = self::latest($people);
        $given = self::latest($people, LinkEventType::Given);
        $actors = self::actors($given);

        return array_values($people->map(function (Person $person) use ($last, $given, $actors): PersonSummary {
            $event = $given->get($person->id);
            $deactivated = $person->deactivated_at !== null;

            return new PersonSummary(
                $person->id,
                $person->name,
                $person->email,
                $person->is_organization_admin,
                $deactivated,
                ! $deactivated && $person->activated_at === null
                    ? LocalTime::date($person->reactivated_at ?? $person->created_at)
                    : null,
                $event === null
                    ? null
                    : 'Último enlace: lo dio '.$actors[$event->actor_id].' el '.LocalTime::dateTime($event->occurred_at),
                ! $deactivated && $last->get($person->id)?->type === LinkEventType::Revoked,
                array_values($person->areas->map(fn (Area $area): string => $area->name)->all()),
            );
        })->all());
    }

    /**
     * Todo lo apuntado de una persona, en orden.
     *
     * @return list<array{what: string, when: string}>
     */
    public static function history(Person $person): array
    {
        $events = LinkEvent::query()
            ->where('organization_id', $person->organization_id)
            ->where('person_id', $person->id)
            ->orderBy('id')
            ->get();
        $actors = self::actors($events);

        return array_values($events->map(fn (LinkEvent $event): array => [
            'what' => match ($event->type) {
                LinkEventType::Given => $actors[$event->actor_id].' dio un enlace',
                LinkEventType::Used => $actors[$event->actor_id].' usó su enlace',
                LinkEventType::EmailCorrected => $actors[$event->actor_id].' corrigió el correo',
                LinkEventType::Revoked => 'Se anuló un enlace que dio '.$actors[$event->actor_id],
            },
            'when' => LocalTime::dateTime($event->occurred_at),
        ])->all());
    }

    /**
     * El último apunte de cada persona, de cualquier clase o de una.
     *
     * @param  Collection<int, Person>  $people
     * @return Collection<array-key, LinkEvent>
     */
    private static function latest(Collection $people, ?LinkEventType $type = null): Collection
    {
        return LinkEvent::query()
            ->selectRaw('distinct on (person_id) *')
            ->whereIn('organization_id', $people->pluck('organization_id')->unique()->all())
            ->whereIn('person_id', $people->modelKeys())
            ->when($type !== null, fn ($query) => $query->where('type', $type))
            // Por orden de apunte: dos pueden tener la misma hora.
            ->orderBy('person_id')
            ->orderByDesc('id')
            ->get()
            ->keyBy('person_id');
    }

    /**
     * Cómo se nombra a quien hizo cada apunte. Puede no ser de la organización.
     *
     * @param  Collection<array-key, LinkEvent>  $events
     * @return array<int, string>
     */
    private static function actors(Collection $events): array
    {
        $names = [];

        foreach (Person::query()->findMany($events->pluck('actor_id')->unique()->all()) as $actor) {
            $names[$actor->id] = $actor->is_holdby_admin ? "{$actor->name} (administra HoldBy)" : $actor->name;
        }

        return $names;
    }
}
