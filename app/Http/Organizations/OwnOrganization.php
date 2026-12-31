<?php

declare(strict_types=1);

namespace App\Http\Organizations;

use App\Infrastructure\Access\Organization;
use App\Infrastructure\Access\Person;
use App\Infrastructure\Projects\Project;
use Illuminate\Http\Request;

/** Lo de la organización de quien pide. Lo de cualquier otra no existe: 404. */
final class OwnOrganization
{
    public static function actor(Request $request): Person
    {
        /** @var Person $actor */
        $actor = $request->user();

        return $actor;
    }

    public static function person(Request $request, string $id): Person
    {
        return Person::query()->where('organization_id', self::actor($request)->organization_id)->findOrFail($id);
    }

    public static function project(Request $request, string $id): Project
    {
        return Project::query()->where('organization_id', self::actor($request)->organization_id)->findOrFail($id);
    }

    public static function name(Request $request): string
    {
        return Organization::query()->findOrFail(self::actor($request)->organization_id)->name;
    }
}
