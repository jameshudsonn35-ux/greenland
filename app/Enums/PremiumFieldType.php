<?php

declare(strict_types=1);

namespace App\Enums;

enum PremiumFieldType: string
{
    case Username = 'username';
    case Phone = 'phone';
    case Url = 'url';
    case Email = 'email';
    case Text = 'text';
    case Select = 'select';
}
