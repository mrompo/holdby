<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Blockers\BlockerAction;
use App\Http\Blockers\BlockerAccess;
use App\Http\Blockers\BlockerChanged;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** La página para corregir un bloqueo. Lo que se escribe lo lleva su componente, BlockerForm. */
final class EditBlockerController
{
    public function __invoke(Request $request, string $blocker, BlockerAccess $access): View|RedirectResponse
    {
        $found = $access->toDo(BlockerAction::Correct, $request, $blocker);

        // Con la página del bloqueo abierta de antes, «Corregir» puede seguir ahí.
        return in_array($found->status, BlockerAction::Correct->origins(), true)
            ? view('blockers.edit', ['blocker' => $found])
            : redirect()->route('blockers.show', $found->id)->with('problem', BlockerChanged::closed(BlockerAction::Correct, $found));
    }
}
