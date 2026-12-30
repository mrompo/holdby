<?php

declare(strict_types=1);

namespace App\Application\Organizations;

use App\Infrastructure\Access\ActivationLinks;
use App\Infrastructure\Access\IssuedLink;
use App\Infrastructure\Access\OrganizationAdmins;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Access\PersonAreas;
use App\Infrastructure\Database\UniqueIndex;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/** Crea una persona con sus áreas y su enlace, todo a la vez o nada (RF-01). */
final class CreatePerson
{
    public function __construct(
        private readonly OrganizationAdmins $admins,
        private readonly PersonAreas $areas,
        private readonly ActivationLinks $links,
    ) {}

    /**
     * @param  list<int>  $areaIds
     *
     * @throws EmailTaken
     */
    public function handle(Person $actor, string $name, string $email, array $areaIds): IssuedLink
    {
        try {
            return DB::transaction(function () use ($actor, $name, $email, $areaIds): IssuedLink {
                [$admin] = $this->admins->lock($actor);
                $person = Person::query()->create(['organization_id' => $admin->organization_id, 'name' => $name, 'email' => $email]);
                $this->areas->set($person, $areaIds);

                return $this->links->issue($person, $admin);
            });
        } catch (UniqueConstraintViolationException $exception) {
            // Lo impide el índice, sea de esta organización o de otra.
            throw UniqueIndex::broke($exception, 'people_email_unique') ? new EmailTaken : $exception;
        }
    }
}
