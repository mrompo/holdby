<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Blockers\BlockerAction;
use App\Domain\Projects\ProjectPermission;
use App\Http\LocalTime;
use App\Http\Organizations\OwnOrganization;
use App\Http\Projects\ProjectAccess;
use App\Infrastructure\Blockers\Blocker;
use App\Infrastructure\Blockers\BlockerEvent;
use App\Infrastructure\Blockers\BlockerHistory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Un bloqueo entero, con su historial, para el equipo de su proyecto (RF-05, RF-18). */
final class ShowBlockerController
{
    public function __invoke(Request $request, string $blocker, ProjectAccess $access, BlockerHistory $history): View
    {
        // El de otra organización no existe: 404. El de un proyecto propio en el que no se está, 403.
        $found = Blocker::query()->where('organization_id', OwnOrganization::actor($request)->organization_id)->findOrFail($blocker);
        $access->project($request, (string) $found->project_id, ProjectPermission::ViewDashboard);

        return view('blockers.show', [
            'blocker' => $found->load(['project', 'feature', 'creator', 'suggestedArea', 'options']),
            'history' => $history->of($found)->map(fn (BlockerEvent $event): array => [
                'what' => match ($event->action) {
                    BlockerAction::Create => "{$event->actor->name} lo creó y quedó por aprobar",
                    BlockerAction::Correct => "{$event->actor->name} lo corrigió y quedó por aprobar",
                },
                'when' => LocalTime::dateTime($event->occurred_at),
            ])->all(),
        ]);
    }
}
