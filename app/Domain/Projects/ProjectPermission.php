<?php

declare(strict_types=1);

namespace App\Domain\Projects;

/**
 * Lo que se puede hacer en un proyecto (RF-02). La lista es fija: un permiso nuevo necesita además una
 * migración, porque la base de datos solo admite estos.
 */
enum ProjectPermission: string
{
    case ViewDashboard = 'view_dashboard';
    case CreateBlockers = 'create_blockers';
    case CreateFeatures = 'create_features';
    case ProposeDelays = 'propose_delays';
    case DecideDelays = 'decide_delays';
    case ApproveBlockers = 'approve_blockers';
    case ReturnBlockers = 'return_blockers';
    case DiscardBlockers = 'discard_blockers';
    case CancelBlockers = 'cancel_blockers';
    case ReviewAnswers = 'review_answers';
    case CloseFeatures = 'close_features';
    case ReopenFeatures = 'reopen_features';
    case AddMembers = 'add_members';
}
