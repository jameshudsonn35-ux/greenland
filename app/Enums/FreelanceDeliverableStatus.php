<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum FreelanceDeliverableStatus: string
{
    use EnumHelpers;

    case Submitted = 'submitted';
    case Accepted = 'accepted';
    case RevisionRequested = 'revision_requested';
    case Rejected = 'rejected';
}
