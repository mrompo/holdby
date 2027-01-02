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
use App\Infrastructure\Blockers\Blocker;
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
        // Si el motivo no vale, vuelve al formulario con lo escrito: así se sabe de qué bloqueo es.
        $request->merge(['blocker' => (string) $found->id]);
        $reason = $request->input('reason');
        $written = is_string($reason) ? $reason : '';
        // Lo que no se entiende solo puede llegar a mano, y no es ninguna versión.
        $seen = OrganizationInput::id($request->input('version')) ?? $found->version + 1;

        try {
            $turnDown->handle(OwnOrganization::actor($request), $found->id, $seen, $action, new Reason($written));
        } catch (ReasonRejected $rejected) {
            // Antes que el error, lo que ha cambiado o que ya no se puede decidir. Lo escrito sigue a la vista.
            return in_array($found->status, $action->origins(), true) && $found->version === $seen
                ? throw ValidationException::withMessages(['reason' => $rejected->getMessage()])->redirectTo(route('blockers.turn-down', [$found->id, $decision->value]))
                : self::tooLate($decision, $access->toDo($action, $request, $blocker), $seen, $written, $history);
        } catch (ChangedMeanwhile|ActionRejected) {
            return self::tooLate($decision, $access->toDo($action, $request, $blocker), $seen, $written, $history);
        }

        return redirect()->route('blockers.show', $found->id)->with('status', $decision->done());
    }

    private static function tooLate(TurnDown $decision, Blocker $now, int $seen, string $written, BlockerHistory $history): Response
    {
        $closed = ! in_array($now->status, $decision->action()->origins(), true);

        return response()->view('blockers.turn-down', [
            'blocker' => $now,
            'decision' => $decision,
            'version' => $now->version,
            'reason' => $written,
            'problem' => $closed ? BlockerChanged::closed($decision->action(), $now) : "No se ha podido {$decision->value}: ha cambiado mientras lo mirabas.",
            'closed' => $closed,
            'since' => HistoryEntry::between($history->of($now), $seen, $now->version),
        ], 409);
    }
}
