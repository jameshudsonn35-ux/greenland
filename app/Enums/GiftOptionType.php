<?php

declare(strict_types=1);

namespace App\Enums;

/** How an option group is rendered: size chips, colour swatches, or a dropdown. */
enum GiftOptionType: string
{
    case Buttons = 'buttons';
    case Swatch = 'swatch';
    case Select = 'select';
}
