<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Projects\ProjectPermission;
use App\Http\Features\FeatureForm;
use App\Http\Projects\ProjectAccess;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** El formulario para crear una feature. */
final class NewFeatureController
{
    public function __invoke(Request $request, string $project, ProjectAccess $access): View
    {
        return view('features.new', [
            'project' => $access->project($request, $project, ProjectPermission::CreateFeatures),
            'form' => FeatureForm::old($request) ?? new FeatureForm,
        ]);
    }
}
