<?php

declare(strict_types=1);

namespace App\Http\Projects;

use App\Domain\Projects\Team;
use App\Infrastructure\Projects\Project;

/** Lo que enseña relleno el formulario de un proyecto. */
final class ProjectForm
{
    /** @param list<int> $memberIds */
    public function __construct(
        public readonly string $name = '',
        public readonly ?int $leaderId = null,
        public readonly ?int $deputyId = null,
        public readonly array $memberIds = [],
    ) {}

    public static function of(Project $project, Team $team): self
    {
        return new self($project->name, $team->leaderId, $team->deputyId, $team->memberIds);
    }

    /**
     * Los mismos cambios, sobre lo que hay ahora: lo que no se había tocado sale como está, y así volver a
     * guardar no quita a quien ha entrado mientras tanto (RF-01).
     *
     * @param  self  $seen  De dónde partían los cambios.
     * @param  self  $now  Cómo está ahora.
     */
    public function onTopOf(self $seen, self $now): self
    {
        $added = array_diff($this->memberIds, $seen->memberIds);
        $removed = array_diff($seen->memberIds, $this->memberIds);

        return new self(
            $this->name === $seen->name ? $now->name : $this->name,
            $this->leaderId === $seen->leaderId ? $now->leaderId : $this->leaderId,
            $this->deputyId === $seen->deputyId ? $now->deputyId : $this->deputyId,
            // Quien ha pasado a liderar o suplir mientras tanto no sale además marcado.
            array_values(array_diff([...$now->memberIds, ...$added], $removed, [$now->leaderId, $now->deputyId])),
        );
    }

    /**
     * Sin quien ya no se puede elegir: si era quien lideraba o suplía, vuelve quien había. Y sin nadie de
     * líder y de suplente a la vez, que pasa al juntar los cambios de dos personas: se podría ver y no guardar.
     *
     * @param  list<int>  $choices
     */
    public function onlyWith(array $choices, self $now): self
    {
        $allowed = fn (?int $id): bool => $id === null || in_array($id, $choices, true);

        $leaderId = $allowed($this->leaderId) ? $this->leaderId : $now->leaderId;
        $deputyId = $allowed($this->deputyId) ? $this->deputyId : $now->deputyId;

        if ($leaderId === $deputyId) {
            // Si ya lidera, sigue suplente quien había. Si se le acaba de elegir para liderar, deja de suplir.
            $deputyId = $leaderId === $now->leaderId ? $now->deputyId : null;
        }

        return new self(
            $this->name,
            $leaderId,
            $deputyId,
            array_values(array_intersect($this->memberIds, $choices)),
        );
    }
}
