<?php

declare(strict_types=1);

namespace App\Infrastructure\Access;

use Illuminate\Database\Eloquent\ModelNotFoundException;

/** Las áreas en las que está cada persona. Se cambian con la organización ya bloqueada. */
final class PersonAreas
{
    /**
     * Las pone exactamente en esas.
     *
     * @param  list<int>  $areaIds
     *
     * @throws ModelNotFoundException si alguna no es de su organización: 404
     */
    public function set(Person $person, array $areaIds): void
    {
        $found = Area::query()->where('organization_id', $person->organization_id)->whereIn('id', $areaIds)->count();

        if ($found !== count(array_unique($areaIds))) {
            throw (new ModelNotFoundException)->setModel(Area::class, $areaIds);
        }

        $person->areas()->syncWithPivotValues($areaIds, ['organization_id' => $person->organization_id]);
    }

    /** @return list<int> */
    public function of(Person $person): array
    {
        /** @var list<int> $ids */
        $ids = $person->areas()->pluck('areas.id')->all();
        sort($ids);

        return $ids;
    }
}
