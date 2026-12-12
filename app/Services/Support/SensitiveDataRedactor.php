<?php

namespace App\Services\Support;

use RuntimeException;

class SensitiveDataRedactor
{
    /**
     * @return array{text: string, wasRedacted: bool}
     */
    public function redact(string $text): array
    {
        $wasRedacted = false;
        $redacted = preg_replace_callback(
            '/(?<!\d)(?:\d[ -]?){12,18}\d(?!\d)/',
            function (array $matches) use (&$wasRedacted): string {
                $digits = preg_replace('/\D/', '', $matches[0]);

                if (! \is_string($digits) || ! $this->isPaymentCardNumber($digits)) {
                    return $matches[0];
                }

                $wasRedacted = true;

                return '[card number removed]';
            },
            $text,
        );

        if ($redacted === null) {
            throw new RuntimeException('Unable to redact payment card data.');
        }

        $redacted = preg_replace_callback(
            '/\b(password|passcode|one[\s-]?time\s+code|otp|pin|recovery\s+code|seed\s+phrase|private\s+key)\b\s*(?:is|:|=)\s*([^\s,;]+)/iu',
            function (array $matches) use (&$wasRedacted): string {
                $wasRedacted = true;

                return $matches[1].' [removed]';
            },
            $redacted,
        );

        if ($redacted === null) {
            throw new RuntimeException('Unable to redact account credentials.');
        }

        return [
            'text' => $redacted,
            'wasRedacted' => $wasRedacted,
        ];
    }

    private function isPaymentCardNumber(string $digits): bool
    {
        if (\strlen($digits) < 13 || \strlen($digits) > 19) {
            return false;
        }

        $sum = 0;
        $double = false;

        for ($index = \strlen($digits) - 1; $index >= 0; $index--) {
            $digit = (int) $digits[$index];

            if ($double) {
                $digit *= 2;
                $digit = $digit > 9 ? $digit - 9 : $digit;
            }

            $sum += $digit;
            $double = ! $double;
        }

        return $sum % 10 === 0;
    }
}
