<?php

declare(strict_types=1);

namespace App\Application\Organizations;

use App\Infrastructure\Access\HoldByAdmins;
use App\Infrastructure\Access\Organization;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Database\UniqueIndex;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

final class RenameOrganization
{
    public function __construct(private readonly HoldByAdmins $admins) {}

    /**
     * @param  string  $seenName  El nombre que veía quien lo cambia.
     *
     * @throws ChangedMeanwhile
     * @throws NameTaken
     */
    public function handle(Person $actor, int $organizationId, string $seenName, string $name): void
    {
        try {
            DB::transaction(function () use ($actor, $organizationId, $seenName, $name): void {
                $this->admins->lock($actor);
                $organization = Organization::query()->lockForUpdate()->findOrFail($organizationId);

                // Si ya se llama como se quería, no hay nada que pisar.
                if ($organization->name !== $seenName && $organization->name !== $name) {
                    throw new ChangedMeanwhile;
                }

                $organization->update(['name' => $name]);
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw UniqueIndex::broke($exception, 'organizations_name_unique') ? new NameTaken : $exception;
        }
    }
}
