<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Blockers\TurnDownBlocker;
use App\Application\Organizations\ChangedMeanwhile;
use App\Domain\Blockers\ActionRejected;
use App\Domain\Blockers\Reason;
use App\Domain\Blockers\ReasonRejected;
use App\Http\Blockers\BlockerAccess;
use App\Http\Blockers\BlockerChanged;
use App\Http\Blockers\HistoryEntry;
use App\Http\Blockers\TurnDown;
use App\Http\Organizations\OrganizationInput;
use App\Http\Organizations\OwnOrganization;
use App\Infrastructure\Blockers\BlockerHistory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

/** Devuelve o descarta un bloqueo (RF-07). Si ha cambiado desde que se leyó, enseña qué y conserva el motivo. */
final class TurnDownBlockerController
{
    public function __invoke(Request $request, string $blocker, TurnDown $decision, BlockerAccess $access, TurnDownBlocker $turnDown, BlockerHistory $history): RedirectResponse|Response
    {
        $action = $decision->action();
        $found = $access->toDo($action, $request, $blocker);
        $written = $request->input('reason');
        // Lo que no se entiende solo puede llegar a mano, y no es ninguna versión.
        $seen = OrganizationInput::id($request->input('version')) ?? $found->version + 1;

        try {
            $turnDown->handle(OwnOrganization::actor($request), $found->id, $seen, $action, new Reason(is_string($written) ? $written : ''));
        } catch (ReasonRejected $rejected) {
            throw ValidationException::withMessages(['reason' => $rejected->getMessage()])->redirectTo(route('blockers.turn-down', [$found->id, $decision->value]));
        } catch (ChangedMeanwhile|ActionRejected) {
            $now = $access->toDo($action, $request, $blocker);
            $closed = ! in_array($now->status, $action->origins(), true);

            return response()->view('blockers.turn-down', [
                'blocker' => $now,
                'decision' => $decision,
                'version' => $now->version,
                'reason' => $written,
                'problem' => $closed ? BlockerChanged::closed($action, $now) : "No se ha podido {$decision->value}: ha cambiado mientras lo mirabas.",
                'closed' => $closed,
                'since' => HistoryEntry::between($history->of($now), $seen, $now->version),
            ], 409);
        }

        return redirect()->route('blockers.show', $found->id)->with('status', $decision->done());
    }
}
