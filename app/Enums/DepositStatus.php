<?php

namespace App\Enums;

enum DepositStatus: string
{
    case Created = 'created';
    case AwaitingPayment = 'awaiting_payment';
    case PendingVerification = 'pending_verification';
    case Confirmed = 'confirmed';
    case Failed = 'failed';
    case Expired = 'expired';
    case UnderReview = 'under_review';
    case Reversed = 'reversed';
    case Refunded = 'refunded';
}