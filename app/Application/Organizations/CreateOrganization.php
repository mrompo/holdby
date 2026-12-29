<?php

declare(strict_types=1);

namespace App\Application\Organizations;

use App\Infrastructure\Access\ActivationLinks;
use App\Infrastructure\Access\HoldByAdmins;
use App\Infrastructure\Access\IssuedLink;
use App\Infrastructure\Access\Organization;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Database\UniqueIndex;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/** Crea una organización con su primer administrador y su enlace, todo a la vez o nada (RF-36). */
final class CreateOrganization
{
    public function __construct(private readonly ActivationLinks $links, private readonly HoldByAdmins $admins) {}

    /**
     * @throws NameTaken
     * @throws EmailTaken
     */
    public function handle(Person $actor, string $name, string $adminName, string $adminEmail): IssuedLink
    {
        try {
            return DB::transaction(function () use ($actor, $name, $adminName, $adminEmail): IssuedLink {
                $giver = $this->admins->lock($actor);
                $organization = Organization::query()->create(['name' => $name]);
                $person = Person::query()->create([
                    'organization_id' => $organization->id,
                    'name' => $adminName,
                    'email' => $adminEmail,
                    'is_organization_admin' => true,
                ]);
                $organization->update(['first_admin_id' => $person->id]);

                return $this->links->issue($person, $giver);
            });
        } catch (UniqueConstraintViolationException $exception) {
            // Lo impide el índice, también cuando dos personas guardan a la vez.
            throw match (true) {
                UniqueIndex::broke($exception, 'organizations_name_unique') => new NameTaken,
                UniqueIndex::broke($exception, 'people_email_unique') => new EmailTaken,
                default => $exception,
            };
        }
    }
}
