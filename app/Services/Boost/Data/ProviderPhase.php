<?php

namespace App\Services\Boost\Data;

/** Provider-agnostic order phase. Anything we do not recognise is Unknown: success is never assumed. */
enum ProviderPhase: string
{
    case Pending = 'pending';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Partial = 'partial';
    case Canceled = 'canceled';
    case Failed = 'failed';
    case Unknown = 'unknown';

    public static function fromRaw(?string $raw): self
    {
        return match ((string) preg_replace('/[\s_-]+/', ' ', strtolower(trim((string) $raw)))) {
            'pending' => self::Pending,
            'processing', 'in progress', 'inprogress' => self::InProgress,
            'completed', 'complete' => self::Completed,
            'partial' => self::Partial,
            'canceled', 'cancelled' => self::Canceled,
            'fail', 'failed', 'error' => self::Failed,
            default => self::Unknown,
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Completed, self::Partial, self::Canceled, self::Failed], true);
    }
}