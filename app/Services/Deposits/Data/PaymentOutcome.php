<?php

namespace App\Services\Deposits\Data;

enum PaymentOutcome: string
{
    case Success = 'success';
    case Failed = 'failed';
    case Pending = 'pending';
    case NotFound = 'not_found';
}