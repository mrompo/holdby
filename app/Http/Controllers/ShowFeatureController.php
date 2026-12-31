<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Features\FeatureAccess;
use App\Http\Features\FeatureForm;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** El formulario para corregir una feature. */
final class ShowFeatureController
{
    public function __invoke(Request $request, string $feature, FeatureAccess $access): View
    {
        $found = $access->feature($request, $feature);
        $now = FeatureForm::of($found);

        return view('features.show', [
            'feature' => $found,
            'form' => FeatureForm::old($request) ?? $now,
            // Tras un error se sigue comparando con lo que se veía, no con lo que haya ahora.
            'seen' => FeatureForm::old($request, 'current_') ?? $now,
            'changed' => false,
        ]);
    }
}
