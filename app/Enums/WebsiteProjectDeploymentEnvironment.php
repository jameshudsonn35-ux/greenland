<?php

declare(strict_types=1);

namespace App\Enums;

enum WebsiteProjectDeploymentEnvironment: string
{
    case Staging = 'staging';
    case Production = 'production';

    public function label(): string
    {
        return ucwords(str_replace('_', ' ', $this->value));
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
