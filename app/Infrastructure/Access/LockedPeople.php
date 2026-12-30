<?php

declare(strict_types=1);

namespace App\Infrastructure\Access;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/** Las personas de una organización, con sus filas bloqueadas. */
final class LockedPeople
{
    /** @param Collection<int, Person> $people */
    public function __construct(private readonly Collection $people) {}

    public function find(int $id): ?Person
    {
        return $this->people->first(fn (Person $person): bool => $person->id === $id);
    }

    /** La persona de otra organización no existe en esta: 404. */
    public function get(int $id): Person
    {
        return $this->find($id) ?? throw (new ModelNotFoundException)->setModel(Person::class, [$id]);
    }

    /** Si queda alguien más que pueda entrar a administrar (RF-38). */
    public function hasAnotherActivatedAdmin(Person $person): bool
    {
        return $this->people->contains(
            fn (Person $other): bool => $other->id !== $person->id && $other->is_organization_admin && $other->activated_at !== null,
        );
    }
}
