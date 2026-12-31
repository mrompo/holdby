<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Projects\ProjectPermission;
use App\Http\Projects\ProjectAccess;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** La página del formulario de un bloqueo. Lo que se escribe lo lleva su componente, BlockerForm. */
final class NewBlockerController
{
    public function __invoke(Request $request, string $project, ProjectAccess $access): View
    {
        return view('blockers.new', ['project' => $access->project($request, $project, ProjectPermission::CreateBlockers)]);
    }
}
