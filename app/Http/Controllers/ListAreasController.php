<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Organizations\OwnOrganization;
use App\Infrastructure\Access\Area;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Las áreas de la organización, con quién está en cada una. */
final class ListAreasController
{
    public function __invoke(Request $request): View
    {
        return view('areas.index', [
            'areas' => Area::query()
                ->where('organization_id', OwnOrganization::actor($request)->organization_id)
                ->with('people')
                ->orderBy('name')
                ->get(),
        ]);
    }
}
