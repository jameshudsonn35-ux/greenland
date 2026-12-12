<?php

namespace App\Enums;

enum SellerBillingCycle: string
{
    case Monthly = 'monthly';
    case Yearly = 'yearly';

    public function label(): string
    {
        return match ($this) {
            self::Monthly => __('monthly'),
            self::Yearly => __('yearly'),
        };
    }
}
