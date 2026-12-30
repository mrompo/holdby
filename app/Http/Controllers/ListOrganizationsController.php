<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Infrastructure\Access\Organization;
use Illuminate\Contracts\View\View;

/** Las organizaciones, con sus administradores y nada más de lo que hay dentro (RF-36). */
final class ListOrganizationsController
{
    public function __invoke(): View
    {
        return view('organizations.index', [
            'organizations' => Organization::query()->with('administrators')->orderBy('name')->get(),
        ]);
    }
}
