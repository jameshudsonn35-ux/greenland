<?php

namespace App\Enums;

enum WalletDirection: string
{
    case In = 'in';
    case Out = 'out';
    case Neutral = 'neutral';

    public function sign(): string
    {
        return match ($this) {
            self::In => '+',
            self::Out => '−',
            self::Neutral => '',
        };
    }
}