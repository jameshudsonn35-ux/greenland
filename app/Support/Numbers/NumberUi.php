<?php

namespace App\Support\Numbers;

use App\Enums\NumberActivationStatus;
use Illuminate\Support\Str;

/**
 * Presentation helpers for the numbers page. No database access, no money maths.
 */
final class NumberUi
{
    private const PALETTE = ['#0ea5e9', '#a855f7', '#f59e0b', '#14b8a6', '#db2777', '#7e22ce', '#d97706', '#0d9488'];

    /** Flag emoji from an ISO 3166-1 alpha-2 code. Empty string when the code is invalid. */
    public static function flag(?string $iso2): string
    {
        $iso2 = strtoupper((string) $iso2);

        if (preg_match('/^[A-Z]{2}$/', $iso2) !== 1) {
            return '';
        }

        return mb_chr(0x1F1E6 + ord($iso2[0]) - 65, 'UTF-8').mb_chr(0x1F1E6 + ord($iso2[1]) - 65, 'UTF-8');
    }

    /** "234" or "+234" becomes "+234"; "+1-684" becomes "+1 684". */
    public static function dial(?string $phoneCode): string
    {
        $clean = trim((string) preg_replace('/[^\d-]/', '', (string) $phoneCode), '-');

        return $clean === '' ? '' : '+'.str_replace('-', ' ', $clean);
    }

    public static function serviceCode(?string $slug, ?string $name): string
    {
        $configured = config('numbers.ui.service_marks.'.(string) $slug.'.code');

        if (is_string($configured) && $configured !== '') {
            return $configured;
        }

        $fallback = mb_strtoupper(mb_substr(trim((string) $name) !== '' ? (string) $name : (string) $slug, 0, 2));

        return $fallback !== '' ? $fallback : '?';
    }

    public static function serviceColor(?string $slug): string
    {
        $configured = config('numbers.ui.service_marks.'.(string) $slug.'.color');

        if (is_string($configured) && preg_match('/^#[0-9a-fA-F]{6}$/', $configured) === 1) {
            return $configured;
        }

        return self::PALETTE[crc32((string) $slug) % count(self::PALETTE)];
    }

    /**
     * Display-only money string. Works on the decimal string, never on floats
     * for anything but the thousands separator of the whole part.
     */
    public static function money(string|int|float|null $amount, ?string $currency): string
    {
        $amount = trim((string) $amount);

        if ($amount === '' || preg_match('/^-?\d+(\.\d+)?$/', $amount) !== 1) {
            return '—';
        }

        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');
        $fraction = str_pad(rtrim(substr($fraction, 0, 4), '0'), 2, '0');
        $currency = strtoupper(trim((string) $currency));
        $prefix = match ($currency) {
            'USD' => '$',
            '' => '',
            default => $currency.' ',
        };

        return $prefix.number_format((int) $whole).'.'.$fraction;
    }

    /**
     * @return array{group: string, label: string, tone: string}
     *                                                          group: waiting | received | review | closed. Any status this method does not know about is treated as closed.
     *                                                          tone: '' | 'g' | 'a' | 'r' (CSS chip modifier)
     */
    public static function status(NumberActivationStatus $status): array
    {
        return match ($status) {
            NumberActivationStatus::Requesting => ['group' => 'waiting', 'label' => 'Getting your number', 'tone' => 'a'],
            NumberActivationStatus::WaitingForSms,
            NumberActivationStatus::WaitingForRetry => ['group' => 'waiting', 'label' => 'Waiting for SMS', 'tone' => 'a'],
            NumberActivationStatus::SmsReceived => ['group' => 'received', 'label' => 'Code received', 'tone' => 'g'],
            NumberActivationStatus::Completed => ['group' => 'received', 'label' => 'Completed', 'tone' => 'g'],
            NumberActivationStatus::Cancelled => ['group' => 'closed', 'label' => 'Cancelled', 'tone' => ''],
            NumberActivationStatus::NeedsReview => ['group' => 'review', 'label' => 'In review', 'tone' => 'a'],
            default => [
                'group' => 'closed',
                'label' => Str::headline($status->name),
                'tone' => preg_match('/expire|fail|error/i', $status->name) === 1 ? 'r' : '',
            ],
        };
    }

    /** Status groups behind an orders tab. null means "no filter". */
    public static function tabGroups(string $tab): ?array
    {
        return match ($tab) {
            'active' => ['waiting', 'review'],
            'completed' => ['received'],
            'closed' => ['closed'],
            default => null,
        };
    }

    /**
     * Backed values of every status that belongs to one of the given groups.
     *
     * @param  list<string>  $groups
     * @return list<string>
     */
    public static function statusValuesForGroups(array $groups): array
    {
        $values = [];

        foreach (NumberActivationStatus::cases() as $case) {
            if (in_array(self::status($case)['group'], $groups, true)) {
                $values[] = $case->value;
            }
        }

        return $values;
    }
}