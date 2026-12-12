<?php

namespace App\Enums;

enum PaymentGatewayType: string
{
    case Card = 'card';
    case BankTransfer = 'bank_transfer';
    case Crypto = 'crypto';
    case MobileMoney = 'mobile_money';
    case Wallet = 'wallet';
    case Manual = 'manual';
    case Other = 'other';
}
