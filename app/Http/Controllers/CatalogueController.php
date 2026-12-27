<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Application;

/** Todos los componentes en una página, para revisarlos. Solo fuera de producción. */
final class CatalogueController
{
    private const array ICONS = [
        'pause', 'clock', 'alert', 'swap', 'check', 'back', 'close', 'chevron',
        'plus', 'copy', 'filter', 'board', 'list', 'inbox', 'layers', 'person',
    ];

    public function __invoke(Application $app): View
    {
        abort_if($app->isProduction(), 404);

        return view('catalogue', ['icons' => self::ICONS]);
    }
}
