<?php

declare(strict_types=1);

namespace App\Enums;

enum WebsiteProjectFileKind: string
{
    case Reference = 'reference';
    case Brief = 'brief';
    case Attachment = 'attachment';
    case Deliverable = 'deliverable';
    case SourceCode = 'source_code';
    case Design = 'design';
    case Documentation = 'documentation';
    case Other = 'other';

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
