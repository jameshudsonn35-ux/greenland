<?php

namespace App\Enums;

enum PaymentGatewayMode: string
{
    case Sandbox = 'sandbox';
    case Production = 'production';
}
