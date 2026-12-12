<?php

namespace App\Enums;

enum GiftCardType: string
{
    case Ecode = 'ecode';
    case Digital = 'digital';
    case Physical = 'physical';

    public function label(): string
    {
        return match ($this) {
            self::Ecode => __('E-code'),
            self::Digital => __('Digital card'),
            self::Physical => __('Physical card'),
        };
    }
    //
}
