<?php

namespace App\Services\Referrals;

use App\Enums\ReferralAttributionStatus;
use App\Enums\ReferralFilter;
use App\Enums\ReferralQualificationType;
use App\Enums\ReferralRewardStatus;
use App\Models\User;
use App\Services\Referrals\Data\ReferralCodeData;
use App\Services\Referrals\Data\ReferralOverview;
use App\Services\Referrals\Data\ReferralProgram;
use App\Services\Referrals\Data\ReferralRewardLine;
use App\Services\Referrals\Data\ReferralRow;
use App\Services\Referrals\Data\ReferralStats;
use App\Support\Money\CurrencyCatalog;
use App\Support\Money\Money;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Read-only view of one user's referral activity. Every query is scoped to that user as the referrer.
 */
final class ReferralDashboard
{
    public function __construct(
        private readonly ReferralSettings $settings,
        private readonly ReferralLinks $links,
        private readonly CurrencyCatalog $currencies,
    ) {}

    public function overview(User $user): ReferralOverview
    {
        $program = $this->settings->program();
        $code = $this->activeCode($user);
        $link = $code ? $this->links->url($code->code) : null;
        $message = $this->links->message();

        return new ReferralOverview(
            program: $program,
            code: $code,
            link: $link,
            shareMessage: $message,
            shareUrls: $link ? $this->links->shareUrls($link, $message) : [],
            stats: $this->stats($user, $program),
        );
    }

    /** The user's first code that can still be used: active, not expired, not out of uses. */
    public function activeCode(User $user): ?ReferralCodeData
    {
        $row = DB::table('referral_codes')
            ->where('user_id', $user->getKey())
            ->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->where(fn ($query) => $query->whereNull('max_uses')->orWhereColumn('uses_count', '<', 'max_uses'))
            ->orderBy('id')
            ->first();

        if (! $row) {
            return null;
        }

        return new ReferralCodeData(
            code: (string) $row->code,
            usesCount: (int) $row->uses_count,
            maxUses: $row->max_uses === null ? null : (int) $row->max_uses,
            expiresAt: $row->expires_at === null ? null : CarbonImmutable::parse((string) $row->expires_at),
            campaign: $row->campaign,
        );
    }

    /** @return LengthAwarePaginator<int, ReferralRow> */
    public function history(User $user, ReferralFilter $filter, int $page, int $perPage): LengthAwarePaginator
    {
        $statuses = $filter->statuses();

        $paginator = DB::table('referral_attributions as a')
            ->join('users as u', 'u.id', '=', 'a.referred_user_id')
            ->where('a.referrer_id', $user->getKey())
            ->when($statuses !== [], fn ($query) => $query->whereIn('a.status', $statuses))
            ->orderByDesc('a.attributed_at')
            ->orderByDesc('a.id')
            ->paginate(max(1, $perPage), ['a.id', 'a.status', 'a.attributed_at', 'u.name'], 'page', max(1, $page));

        $ids = collect($paginator->items())->pluck('id')->all();

        // One query for every qualification and reward on this page (no N+1).
        $qualifications = $ids === []
            ? collect()
            : DB::table('referral_qualifications as q')
                ->leftJoin('referral_rewards as r', 'r.referral_qualification_id', '=', 'q.id')
                ->whereIn('q.referral_attribution_id', $ids)
                ->orderBy('q.id')
                ->get([
                    'q.referral_attribution_id as attribution_id',
                    'q.qualification_type as type',
                    'q.status as qualification_status',
                    'r.amount',
                    'r.currency_code',
                    'r.status as reward_status',
                ])
                ->groupBy('attribution_id');

        $this->currencies->preload($qualifications->flatten(1)->pluck('currency_code'));

        return $paginator->through(fn (object $attribution) => $this->row(
            $attribution,
            $qualifications->get($attribution->id, collect()),
        ));
    }

    private function stats(User $user, ReferralProgram $program): ReferralStats
    {
        $id = $user->getKey();

        $counts = DB::table('referral_attributions')
            ->where('referrer_id', $id)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $rewards = DB::table('referral_rewards')
            ->where('referrer_id', $id)
            ->selectRaw('currency_code, status, sum(amount) as total, count(*) as rewards')
            ->groupBy('currency_code', 'status')
            ->get();

        $this->currencies->preload($rewards->pluck('currency_code'));

        /** @var array<string, Money> $paid */
        $paid = [];
        /** @var array<string, Money> $open */
        $open = [];
        $counted = 0;

        foreach ($rewards as $row) {
            $status = ReferralRewardStatus::tryFrom((string) $row->status);

            if ($status === null || $status === ReferralRewardStatus::Reversed) {
                continue;
            }

            $counted += (int) $row->rewards;
            $amount = $this->currencies->money($row->total, (string) $row->currency_code);
            $code = (string) $row->currency_code;

            if ($status === ReferralRewardStatus::Paid) {
                $paid[$code] = isset($paid[$code]) ? $paid[$code]->plus($amount) : $amount;
            } else {
                $open[$code] = isset($open[$code]) ? $open[$code]->plus($amount) : $amount;
            }
        }

        $waiting = (int) ($counts[ReferralAttributionStatus::Attributed->value] ?? 0);
        $qualified = (int) ($counts[ReferralAttributionStatus::Qualified->value] ?? 0);

        return new ReferralStats(
            joined: $waiting + $qualified,
            qualified: $qualified,
            waiting: $waiting,
            earned: $paid === [] ? [$this->currencies->zero($program->currency)] : array_values($paid),
            pending: $open === [] ? [$this->currencies->zero($program->currency)] : array_values($open),
            rewardsCounted: $counted,
        );
    }

    private function row(object $attribution, Collection $qualifications): ReferralRow
    {
        $status = ReferralAttributionStatus::tryFrom((string) $attribution->status) ?? ReferralAttributionStatus::Attributed;
        $name = $this->maskName((string) $attribution->name);

        $rewards = [];
        $awaiting = false;

        foreach ($qualifications as $item) {
            if ($item->reward_status === null) {
                $awaiting = $awaiting || $item->qualification_status === 'confirmed';

                continue;
            }

            $rewardStatus = ReferralRewardStatus::tryFrom((string) $item->reward_status);

            if ($rewardStatus === null || $item->amount === null) {
                continue;
            }

            $rewards[] = new ReferralRewardLine(
                $this->currencies->money($item->amount, (string) $item->currency_code),
                $rewardStatus,
            );
        }

        return new ReferralRow(
            id: (int) $attribution->id,
            name: $name,
            initial: mb_strtoupper(mb_substr($name, 0, 1)),
            joinedAt: CarbonImmutable::parse((string) $attribution->attributed_at),
            status: $status,
            activity: $this->activity($status, $qualifications->where('qualification_status', 'confirmed')),
            rewards: $rewards,
            awaitingReward: $awaiting,
        );
    }

    private function activity(ReferralAttributionStatus $status, Collection $confirmed): string
    {
        if ($status === ReferralAttributionStatus::Rejected) {
            return __('This sign-up is not eligible for a reward.');
        }

        if ($confirmed->isEmpty()) {
            return __('Signed up. Waiting for their first qualifying activity.');
        }

        return $confirmed
            ->map(fn (object $item) => ReferralQualificationType::tryFrom((string) $item->type)?->activityLabel()
                ?? Str::headline((string) $item->type))
            ->unique()
            ->implode(' · ');
    }

    /** First name and last initial only: a friend's details stay private. */
    private function maskName(string $name): string
    {
        $parts = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($parts === []) {
            return __('New member');
        }

        $first = mb_substr($parts[0], 0, 24);

        return count($parts) > 1
            ? $first.' '.mb_strtoupper(mb_substr(end($parts), 0, 1)).'.'
            : $first;
    }
}