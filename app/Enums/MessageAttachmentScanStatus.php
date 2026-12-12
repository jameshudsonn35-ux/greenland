<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum MessageAttachmentScanStatus: string
{
    use EnumHelpers;

    case Pending = 'pending';
    case Clean = 'clean';
    case Infected = 'infected';
    case Failed = 'failed';
    case NotRequired = 'not_required';
}
