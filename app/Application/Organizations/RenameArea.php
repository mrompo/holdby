<?php

declare(strict_types=1);

namespace App\Application\Organizations;

use App\Infrastructure\Access\Area;
use App\Infrastructure\Access\OrganizationAdmins;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Database\UniqueIndex;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

final class RenameArea
{
    public function __construct(private readonly OrganizationAdmins $admins) {}

    /**
     * @param  string  $seenName  El nombre que veía quien lo cambia.
     *
     * @throws ChangedMeanwhile
     * @throws NameTaken
     */
    public function handle(Person $actor, int $areaId, string $seenName, string $name): void
    {
        try {
            DB::transaction(function () use ($actor, $areaId, $seenName, $name): void {
                [$admin] = $this->admins->lock($actor);
                $area = Area::query()->where('organization_id', $admin->organization_id)->findOrFail($areaId);

                // Si ya se llama como se quería, no hay nada que pisar.
                if ($area->name !== $seenName && $area->name !== $name) {
                    throw new ChangedMeanwhile;
                }

                $area->update(['name' => $name]);
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw UniqueIndex::broke($exception, 'areas_name_unique') ? new NameTaken : $exception;
        }
    }
}
