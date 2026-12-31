<?php

declare(strict_types=1);

namespace App\Http\Features;

use App\Domain\Projects\ProjectPermission;
use App\Http\Organizations\OwnOrganization;
use App\Http\Projects\ProjectAccess;
use App\Infrastructure\Features\Feature;
use Illuminate\Http\Request;

/** La feature de una dirección, si quien la pide puede cambiarla. La de otra organización no existe: 404. */
final class FeatureAccess
{
    public function __construct(private readonly ProjectAccess $projects) {}

    public function feature(Request $request, string $id): Feature
    {
        $feature = Feature::query()->where('organization_id', OwnOrganization::actor($request)->organization_id)->findOrFail($id);
        $this->projects->project($request, (string) $feature->project_id, ProjectPermission::CreateFeatures);

        return $feature;
    }
}
