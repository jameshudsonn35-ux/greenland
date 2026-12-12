<?php

namespace App\Services\Referrals;

use App\Models\ReferralCode;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Gives a user a referral code if they have no usable one. Safe to call repeatedly or concurrently.
 */
final class ReferralCodeIssuer
{
    /** No I, L, O, 0 or 1, so a code is easy to read out loud and type. */
    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public function __construct(private readonly ReferralDashboard $dashboard) {}

    public function issueFor(User $user): string
    {
        return DB::transaction(function () use ($user): string {
            // Serialise concurrent requests for the same user (no-op on SQLite).
            DB::table('users')->where('id', $user->getKey())->lockForUpdate()->value('id');

            $existing = $this->dashboard->activeCode($user);

            if ($existing !== null) {
                return $existing->code;
            }

            for ($attempt = 0; $attempt < 8; $attempt++) {
                $code = $this->candidate();

                try {
                    // Nested transaction = savepoint, so a collision doesn't poison the outer one.
                    DB::transaction(function () use ($user, $code): void {
                        (new ReferralCode)->forceFill([
                            'user_id' => $user->getKey(),
                            'code' => $code,
                            'is_active' => true,
                            'uses_count' => 0,
                        ])->save();
                    });

                    return $code;
                } catch (UniqueConstraintViolationException) {
                    continue;
                }
            }

            throw new RuntimeException('Unable to generate a unique referral code.');
        });
    }

    private function candidate(): string
    {
        $length = max(6, min(20, (int) config('greenland.referrals.code_length', 8)));
        $max = strlen(self::ALPHABET) - 1;
        $code = '';

        for ($i = 0; $i < $length; $i++) {
            $code .= self::ALPHABET[random_int(0, $max)];
        }

        return $code;
    }
}