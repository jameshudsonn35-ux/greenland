<?php

namespace App\Enums;

enum WithdrawalStatus: string
{
    case Requested = 'requested';
    case PendingReview = 'pending_review';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Reserved = 'reserved';
    case Queued = 'queued';
    case Submitted = 'submitted';
    case PendingProvider = 'pending_provider';
    case Paid = 'paid';
    case Failed = 'failed';
    case Canceled = 'canceled';
    case Reversed = 'reversed';
    case ReconciliationRequired = 'reconciliation_required';
}