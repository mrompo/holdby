<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Blockers\BlockerAction;
use App\Http\Blockers\BlockerAccess;
use App\Http\Blockers\BlockerChanged;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** La página para aprobar un bloqueo (RF-06). Lo que se elige lo lleva su componente, ApprovalForm. */
final class ApproveBlockerController
{
    public function __invoke(Request $request, string $blocker, BlockerAccess $access): View|RedirectResponse
    {
        $found = $access->toDo(BlockerAction::Approve, $request, $blocker);

        // Con la página del bloqueo abierta de antes, «Aprobar» puede seguir ahí.
        return in_array($found->status, BlockerAction::Approve->origins(), true)
            ? view('blockers.approve', ['blocker' => $found])
            : redirect()->route('blockers.show', $found->id)->with('problem', BlockerChanged::closed(BlockerAction::Approve, $found));
    }
}
