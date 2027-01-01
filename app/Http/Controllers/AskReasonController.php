<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Blockers\BlockerAccess;
use App\Http\Blockers\BlockerChanged;
use App\Http\Blockers\TurnDown;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** La página para devolver o descartar un bloqueo, que pide el motivo (RF-07). */
final class AskReasonController
{
    public function __invoke(Request $request, string $blocker, TurnDown $decision, BlockerAccess $access): View|RedirectResponse
    {
        $found = $access->toDo($decision->action(), $request, $blocker);

        // Con la página del bloqueo abierta de antes, el botón puede seguir ahí.
        if (! in_array($found->status, $decision->action()->origins(), true)) {
            return redirect()->route('blockers.show', $found->id)->with('problem', BlockerChanged::closed($decision->action(), $found));
        }

        $version = $request->old('version');
        $reason = $request->old('reason');

        return view('blockers.turn-down', [
            'blocker' => $found,
            'decision' => $decision,
            // Tras un error se sigue comparando con lo que se leyó, no con lo que haya ahora.
            'version' => is_string($version) ? $version : $found->version,
            'reason' => is_string($reason) ? $reason : '',
            'problem' => null,
            'closed' => false,
            'since' => [],
        ]);
    }
}
