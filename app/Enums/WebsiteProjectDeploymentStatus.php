<?php

declare(strict_types=1);

namespace App\Enums;

enum WebsiteProjectDeploymentStatus: string
{
    case Pending = 'pending';
    case Deploying = 'deploying';
    case Deployed = 'deployed';
    case Failed = 'failed';
    case RolledBack = 'rolled_back';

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
