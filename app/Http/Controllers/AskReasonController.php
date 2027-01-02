<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Blockers\BlockerAccess;
use App\Http\Blockers\BlockerChanged;
use App\Http\Blockers\HistoryEntry;
use App\Http\Blockers\TurnDown;
use App\Http\Organizations\OrganizationInput;
use App\Infrastructure\Blockers\BlockerHistory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\ViewErrorBag;

/** La página para devolver o descartar un bloqueo, que pide el motivo (RF-07). */
final class AskReasonController
{
    public function __invoke(Request $request, string $blocker, TurnDown $decision, BlockerAccess $access, BlockerHistory $history): View|RedirectResponse
    {
        $found = $access->toDo($decision->action(), $request, $blocker);

        $closed = ! in_array($found->status, $decision->action()->origins(), true);
        // Con dos pestañas, lo que no valía puede ser de otro bloqueo: ni lo escrito ni su error salen en este.
        $own = $request->old('blocker') === (string) $found->id;
        $version = $own ? $request->old('version') : null;
        $reason = $own ? $request->old('reason') : null;
        $written = is_string($reason) ? $reason : '';

        // Con la página del bloqueo abierta de antes, el botón puede seguir ahí.
        if ($closed && $written === '') {
            return redirect()->route('blockers.show', $found->id)->with('problem', BlockerChanged::closed($decision->action(), $found));
        }

        return view('blockers.turn-down', [
            'blocker' => $found,
            'decision' => $decision,
            // Tras un error se sigue comparando con lo que se leyó, no con lo que haya ahora.
            'version' => is_string($version) ? $version : $found->version,
            'reason' => $written,
            // Si se ha decidido justo después de un motivo que no valía, lo escrito se enseña para copiarlo.
            'problem' => $closed ? BlockerChanged::closed($decision->action(), $found) : null,
            'closed' => $closed,
            'errors' => $own ? $request->session()->get('errors', new ViewErrorBag) : new ViewErrorBag,
            'since' => $closed ? HistoryEntry::between($history->of($found), OrganizationInput::id($version) ?? $found->version, $found->version) : [],
        ]);
    }
}
