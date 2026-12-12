<?php

namespace App\Services\Boost\Data;

enum PlaceOutcome: string
{
    case Accepted = 'accepted';   // the provider returned an order id
    case Rejected = 'rejected';   // definitely not placed: safe to refund
    case Ambiguous = 'ambiguous'; // may or may not exist: never retry, never refund automatically
}