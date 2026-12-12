<?php

namespace App\Exceptions;

use Illuminate\Database\Eloquent\Model;
use RuntimeException;

final class InvalidNumberTransitionException extends RuntimeException
{
    public static function forSubject(Model $subject, string $from, string $to): self
    {
        return new self(sprintf(
            'Invalid transition for %s #%s: %s -> %s.',
            class_basename($subject),
            (string) $subject->getKey(),
            $from,
            $to,
        ));
    }
}