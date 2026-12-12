<?php

namespace App\Services\Referrals;

use App\Enums\ReferralQualificationType;
use App\Services\Referrals\Data\ReferralProgram;
use App\Support\Money\CurrencyCatalog;
use Illuminate\Support\Facades\DB;

/**
 * Reads the referrals.* admin settings (see SettingSeeder) and returns one typed programme object.
 * Anything missing or unreadable falls back to config('greenland.referrals.defaults').
 */
final class ReferralSettings
{
    private const KEYS = [
        'enabled', 'reward_amount', 'reward_currency', 'seller_reward_amount',
        'qualifying_events', 'reward_hold_days', 'attribution_days', 'max_rewards_per_user',
    ];

    public function __construct(private readonly CurrencyCatalog $currencies) {}

    public function program(): ReferralProgram
    {
        $defaults = (array) config('greenland.referrals.defaults', []);
        $stored = $this->raw();

        $value = function (string $name) use ($stored, $defaults): mixed {
            $raw = $stored['referrals.'.$name] ?? null;

            return $raw === null || $raw === '' ? ($defaults[$name] ?? null) : $raw;
        };

        $currency = strtoupper(trim((string) $value('reward_currency')));
        $currency = preg_match('/^[A-Z0-9]{2,10}$/', $currency) ? $currency : 'USD';

        $events = $this->list($value('qualifying_events'));
        $events = array_values(array_intersect($events, ReferralQualificationType::values()));

        return new ReferralProgram(
            enabled: filter_var($value('enabled'), FILTER_VALIDATE_BOOLEAN),
            currency: $currency,
            orderReward: $this->currencies->money($value('reward_amount'), $currency),
            sellerReward: $this->currencies->money($value('seller_reward_amount'), $currency),
            events: $events,
            holdDays: max(0, min(90, (int) $value('reward_hold_days'))),
            attributionDays: max(1, min(365, (int) $value('attribution_days'))),
            maxRewards: max(0, (int) $value('max_rewards_per_user')),
        );
    }

    /**
     * The one place that touches storage. Swap this for SettingsService once its API is confirmed.
     *
     * @return array<string, mixed>
     */
    private function raw(): array
    {
        $keys = array_map(fn (string $name) => 'referrals.'.$name, self::KEYS);

        return rescue(
            fn () => DB::table('settings')->whereIn('key', $keys)->pluck('value', 'key')->all(),
            [],
        );
    }

    /** @return list<string> */
    private function list(mixed $value): array
    {
        if (is_string($value)) {
            $value = json_decode($value, true);
        }

        return is_array($value) ? array_values(array_filter($value, 'is_string')) : [];
    }
}