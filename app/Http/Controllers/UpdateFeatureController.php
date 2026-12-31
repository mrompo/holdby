<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Features\UpdateFeature;
use App\Application\Organizations\ChangedMeanwhile;
use App\Application\Organizations\NameTaken;
use App\Http\Features\FeatureAccess;
use App\Http\Features\FeatureForm;
use App\Http\Organizations\OwnOrganization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

final class UpdateFeatureController
{
    public function __invoke(Request $request, string $feature, FeatureAccess $access, UpdateFeature $update): RedirectResponse|Response
    {
        $found = $access->feature($request, $feature);
        $back = route('features.show', $found->id);
        $form = FeatureForm::sent($request);

        try {
            $details = $form->details();
        } catch (ValidationException $exception) {
            throw $exception->redirectTo($back);
        }

        try {
            $seen = FeatureForm::sent($request, 'current_')->details();
        } catch (ValidationException) {
            // Solo a mano puede llegar algo que nunca se ha guardado.
            throw ValidationException::withMessages(['name' => 'No se ha podido comprobar qué había antes. Vuelve a abrir la feature.'])->redirectTo($back);
        }

        try {
            $update->handle(OwnOrganization::actor($request), $found->id, $seen, $details);
        } catch (ChangedMeanwhile) {
            $now = $access->feature($request, $feature);

            return response()->view('features.show', ['feature' => $now, 'form' => $form, 'seen' => FeatureForm::of($now), 'changed' => true], 409);
        } catch (NameTaken) {
            throw ValidationException::withMessages(['name' => FeatureForm::NAME_TAKEN])->redirectTo($back);
        }

        return redirect()->route('projects.show', $found->project_id)->with('status', 'La feature se ha guardado.');
    }
}
