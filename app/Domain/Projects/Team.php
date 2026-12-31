<?php

declare(strict_types=1);

namespace App\Domain\Projects;

/** Quién está en un proyecto y con qué rol: siempre alguien al frente, y nadie dos veces (RF-02). */
final class Team
{
    /** Sin contar a quien lidera ni a quien suple (RF-01). Es lo que cabe en el formulario que los cambia. */
    public const int MAX_MEMBERS = 980;

    /** @var list<int> Por orden, sin repetir. */
    public readonly array $memberIds;

    /**
     * @param  list<int>  $memberIds
     *
     * @throws RepeatedPerson
     * @throws TooManyMembers
     */
    public function __construct(public readonly int $leaderId, public readonly ?int $deputyId, array $memberIds)
    {
        $memberIds = array_values(array_unique($memberIds));
        sort($memberIds);

        if ($leaderId === $deputyId || in_array($leaderId, $memberIds, true) || in_array($deputyId, $memberIds, true)) {
            throw new RepeatedPerson;
        }

        if (count($memberIds) > self::MAX_MEMBERS) {
            throw new TooManyMembers;
        }

        $this->memberIds = $memberIds;
    }

    /**
     * El equipo que resulta de cambiarlo. Quien ya era miembro y pasa a liderar o suplir deja de ser miembro
     * aunque siga marcado, y quien deja de liderar o de suplir queda como miembro (CA-62, RF-01).
     *
     * @param  list<int>  $memberIds
     *
     * @throws RepeatedPerson
     * @throws TooManyMembers
     */
    public function changedTo(int $leaderId, ?int $deputyId, array $memberIds): self
    {
        $promoted = array_intersect([$leaderId, $deputyId], $this->memberIds);
        $replaced = array_diff(array_filter([$this->leaderId, $this->deputyId], is_int(...)), [$leaderId, $deputyId]);

        return new self($leaderId, $deputyId, [...array_diff($memberIds, $promoted), ...$replaced]);
    }

    /**
     * El mismo equipo con un miembro más.
     *
     * @throws RepeatedPerson si ya está en él, con el rol que sea
     * @throws TooManyMembers
     */
    public function withMember(int $personId): self
    {
        if (isset($this->assignments()[$personId])) {
            throw new RepeatedPerson;
        }

        return new self($this->leaderId, $this->deputyId, [...$this->memberIds, $personId]);
    }

    /** @return array<int, ProjectRole> El rol de cada persona, por su identificador y en ese orden. */
    public function assignments(): array
    {
        $roles = [$this->leaderId => ProjectRole::Leader];

        if ($this->deputyId !== null) {
            $roles[$this->deputyId] = ProjectRole::Deputy;
        }

        $roles += array_fill_keys($this->memberIds, ProjectRole::Member);
        ksort($roles);

        return $roles;
    }

    public function equals(self $other): bool
    {
        return $this->assignments() === $other->assignments();
    }
}
