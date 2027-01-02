<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Blockers\BlockerAction;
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

        $person = OwnOrganization::actor($request);

        return view('blockers.show', [
            'blocker' => $found->load(['project', 'feature', 'creator', 'suggestedArea', 'area', 'assignee', 'options']),
            'canApprove' => $access->offers(BlockerAction::Approve, $person, $found),
            'canCorrect' => $access->offers(BlockerAction::Correct, $person, $found),
            'history' => $history->of($found)->map(HistoryEntry::of(...))->all(),
        ]);
    }
}
