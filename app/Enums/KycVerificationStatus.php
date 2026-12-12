<?php

namespace App\Enums;

enum KycVerificationStatus: string
{
    case NotStarted = 'not_started';
    case Pending = 'pending';
    case Submitted = 'submitted';
    case InReview = 'in_review';
    case RequiresMoreInfo = 'requires_more_info';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Expired = 'expired';
    case Error = 'error';
    case Canceled = 'canceled';
}
