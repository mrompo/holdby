<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Blockers\BlockerAccess;
use App\Http\Blockers\HistoryEntry;
use App\Http\Organizations\OwnOrganization;
use App\Infrastructure\Blockers\BlockerHistory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Un bloqueo entero, con su historial, para el equipo de su proyecto (RF-05, RF-18). */
final class ShowBlockerController
{
    public function __invoke(Request $request, string $blocker, BlockerAccess $access, BlockerHistory $history): View
    {
        $found = $access->toSee($request, $blocker);

        return view('blockers.show', [
            'blocker' => $found->load(['project', 'feature', 'creator', 'suggestedArea', 'options']),
            'canCorrect' => $access->canCorrect(OwnOrganization::actor($request), $found),
            'history' => $history->of($found)->map(HistoryEntry::of(...))->all(),
        ]);
    }
}
