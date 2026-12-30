<?php

declare(strict_types=1);

namespace App\Application\Organizations;

use App\Infrastructure\Access\Area;
use App\Infrastructure\Access\OrganizationAdmins;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Database\UniqueIndex;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

final class CreateArea
{
    public function __construct(private readonly OrganizationAdmins $admins) {}

    /** @throws NameTaken */
    public function handle(Person $actor, string $name): void
    {
        try {
            DB::transaction(function () use ($actor, $name): void {
                [$admin] = $this->admins->lock($actor);
                Area::query()->create(['organization_id' => $admin->organization_id, 'name' => $name]);
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw UniqueIndex::broke($exception, 'areas_name_unique') ? new NameTaken : $exception;
        }
    }
}
