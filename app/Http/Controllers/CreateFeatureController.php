<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Features\CreateFeature;
use App\Application\Organizations\NameTaken;
use App\Domain\Projects\ProjectPermission;
use App\Http\Features\FeatureForm;
use App\Http\Organizations\OwnOrganization;
use App\Http\Projects\ProjectAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class CreateFeatureController
{
    public function __invoke(Request $request, string $project, ProjectAccess $access, CreateFeature $create): RedirectResponse
    {
        // Antes de validar: el proyecto de otra organización no existe, se envíe lo que se envíe.
        $id = $access->project($request, $project, ProjectPermission::CreateFeatures)->id;

        try {
            $create->handle(OwnOrganization::actor($request), $id, FeatureForm::sent($request)->details());
        } catch (NameTaken) {
            throw ValidationException::withMessages(['name' => FeatureForm::NAME_TAKEN])->redirectTo(route('features.new', $id));
        } catch (ValidationException $exception) {
            throw $exception->redirectTo(route('features.new', $id));
        }

        return redirect()->route('projects.show', $id)->with('status', 'La feature se ha creado.');
    }
}
