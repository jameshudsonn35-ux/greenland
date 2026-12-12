<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum FreelanceProjectStatus: string
{
    use EnumHelpers;

    case AwaitingRequirements = 'awaiting_requirements';
    case AwaitingAcceptance = 'awaiting_acceptance';
    case InProgress = 'in_progress';
    case Delivered = 'delivered';
    case RevisionRequested = 'revision_requested';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
}
