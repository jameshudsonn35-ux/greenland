<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum SupportTicketAssignmentAction: string
{
    use EnumHelpers;

    case Assigned = 'assigned';
    case Reassigned = 'reassigned';
    case Unassigned = 'unassigned';
}
