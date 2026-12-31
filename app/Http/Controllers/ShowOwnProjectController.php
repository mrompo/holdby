<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Projects\ProjectPage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** La página de un proyecto, para quien está en él (RF-34). */
final class ShowOwnProjectController
{
    public function __invoke(Request $request, string $project, ProjectPage $page): View
    {
        return $page->view($request, $project);
    }
}
