<?php

namespace App\Enums;

enum KycManualReviewStatus: string
{
    case Pending = 'pending';
    case InReview = 'in_review';
    case RequiresMoreInfo = 'requires_more_info';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Canceled = 'canceled';
}
