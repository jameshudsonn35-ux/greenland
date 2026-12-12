<?php

namespace App\Services\P2p;

use App\Enums\P2pAdStatus;
use App\Enums\P2pMerchantStatus;
use App\Models\Admin;
use App\Models\P2pAd;
use App\Models\P2pMerchant;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class P2pMerchantManagementService
{
    public function createPending(
        Admin $admin,
        int $userId,
        string $displayName,
        CarbonInterface $termsAcceptedAt,
    ): P2pMerchant {
        Gate::forUser($admin)->authorize('p2p-merchants.approve');

        $displayName = $this->normalizeDisplayName($displayName, 'display_name');

        if ($termsAcceptedAt->isFuture()) {
            throw ValidationException::withMessages([
                'terms_accepted_at' => __('The terms acceptance time cannot be in the future.'),
            ]);
        }

        return DB::transaction(function () use ($userId, $displayName, $termsAcceptedAt): P2pMerchant {
            $user = User::query()->lockForUpdate()->findOrFail($userId);

            if ($user->email_verified_at === null) {
                throw ValidationException::withMessages([
                    'user_id' => __('Only users with a verified email can be added as P2P merchants.'),
                ]);
            }

            if (P2pMerchant::query()->where('user_id', $user->getKey())->exists()) {
                throw ValidationException::withMessages([
                    'user_id' => __('This user already has a P2P merchant record.'),
                ]);
            }

            return P2pMerchant::query()->create([
                'user_id' => $user->getKey(),
                'status' => P2pMerchantStatus::Pending,
                'display_name' => $displayName,
                'terms_accepted_at' => $termsAcceptedAt,
            ]);
        }, attempts: 3);
    }

    public function saveProfile(User $user, string $displayName, bool $acceptTerms): P2pMerchant
    {
        $displayName = $this->normalizeDisplayName($displayName, 'displayName');

        return DB::transaction(function () use ($user, $displayName, $acceptTerms): P2pMerchant {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->getKey());

            if ($lockedUser->email_verified_at === null) {
                throw ValidationException::withMessages([
                    'profile' => __('Verify your email address before creating a P2P merchant profile.'),
                ]);
            }

            $merchant = P2pMerchant::query()
                ->where('user_id', $lockedUser->getKey())
                ->lockForUpdate()
                ->first();

            if (($merchant === null || $merchant->terms_accepted_at === null) && ! $acceptTerms) {
                throw ValidationException::withMessages([
                    'acceptTerms' => __('Accept the P2P seller terms before continuing.'),
                ]);
            }

            if ($merchant === null) {
                $merchant = new P2pMerchant([
                    'user_id' => $lockedUser->getKey(),
                    'status' => P2pMerchantStatus::Pending,
                ]);
            }

            $merchant->forceFill([
                'display_name' => $displayName,
                'terms_accepted_at' => $merchant->terms_accepted_at ?? now(),
            ])->save();

            return $merchant->refresh();
        }, attempts: 3);
    }

    public function approve(Admin $admin, int $merchantId, ?string $note = null): P2pMerchant
    {
        Gate::forUser($admin)->authorize('p2p-merchants.approve');

        return DB::transaction(function () use ($admin, $merchantId, $note): P2pMerchant {
            $merchant = $this->lockMerchant($merchantId);

            if ($merchant->status !== P2pMerchantStatus::Pending || $merchant->terms_accepted_at === null) {
                throw ValidationException::withMessages([
                    'record' => __('Only a pending merchant with accepted terms can be approved.'),
                ]);
            }

            $user = User::query()->whereKey($merchant->user_id)->whereNotNull('email_verified_at')->exists();

            if (! $user) {
                throw ValidationException::withMessages([
                    'record' => __('The merchant user must have a verified email before approval.'),
                ]);
            }

            return $this->recordReview($admin, $merchant, P2pMerchantStatus::Approved, $note);
        }, attempts: 3);
    }

    public function reject(Admin $admin, int $merchantId, string $note): P2pMerchant
    {
        Gate::forUser($admin)->authorize('p2p-merchants.approve');

        return DB::transaction(function () use ($admin, $merchantId, $note): P2pMerchant {
            $merchant = $this->lockMerchant($merchantId);

            if ($merchant->status !== P2pMerchantStatus::Pending) {
                throw ValidationException::withMessages([
                    'record' => __('Only a pending merchant can be rejected.'),
                ]);
            }

            return $this->recordReview($admin, $merchant, P2pMerchantStatus::Rejected, $note, requiredNote: true);
        }, attempts: 3);
    }

    public function suspend(Admin $admin, int $merchantId, string $note): P2pMerchant
    {
        Gate::forUser($admin)->authorize('p2p-merchants.suspend');

        return DB::transaction(function () use ($admin, $merchantId, $note): P2pMerchant {
            $merchant = $this->lockMerchant($merchantId);

            if ($merchant->status !== P2pMerchantStatus::Approved) {
                throw ValidationException::withMessages([
                    'record' => __('Only an approved merchant can be suspended.'),
                ]);
            }

            $note = $this->normalizeNote($note, required: true);
            $activeAds = P2pAd::query()
                ->with('assetNetwork')
                ->where('user_id', $merchant->user_id)
                ->where('status', P2pAdStatus::Active)
                ->lockForUpdate()
                ->get();

            foreach ($activeAds as $ad) {
                $ad->forceFill([
                    'status' => P2pAdStatus::Paused,
                    'status_note' => $note,
                ])->save();
            }

            return $this->recordReview($admin, $merchant, P2pMerchantStatus::Suspended, $note);
        }, attempts: 3);
    }

    public function restore(Admin $admin, int $merchantId, ?string $note = null): P2pMerchant
    {
        Gate::forUser($admin)->authorize('p2p-merchants.approve');

        return DB::transaction(function () use ($admin, $merchantId, $note): P2pMerchant {
            $merchant = $this->lockMerchant($merchantId);

            if ($merchant->status !== P2pMerchantStatus::Suspended) {
                throw ValidationException::withMessages([
                    'record' => __('Only a suspended merchant can be restored.'),
                ]);
            }

            return $this->recordReview($admin, $merchant, P2pMerchantStatus::Approved, $note);
        }, attempts: 3);
    }

    public function reopenReview(Admin $admin, int $merchantId, string $note): P2pMerchant
    {
        Gate::forUser($admin)->authorize('p2p-merchants.approve');

        return DB::transaction(function () use ($admin, $merchantId, $note): P2pMerchant {
            $merchant = $this->lockMerchant($merchantId);

            if ($merchant->status !== P2pMerchantStatus::Rejected) {
                throw ValidationException::withMessages([
                    'record' => __('Only a rejected merchant can be returned to review.'),
                ]);
            }

            return $this->recordReview($admin, $merchant, P2pMerchantStatus::Pending, $note, requiredNote: true);
        }, attempts: 3);
    }

    private function lockMerchant(int $merchantId): P2pMerchant
    {
        return P2pMerchant::query()->lockForUpdate()->findOrFail($merchantId);
    }

    private function normalizeDisplayName(string $displayName, string $errorKey): string
    {
        $displayName = trim($displayName);

        if ($displayName === '' || mb_strlen($displayName) > 60) {
            throw ValidationException::withMessages([
                $errorKey => __('Enter a merchant name of at most 60 characters.'),
            ]);
        }

        return $displayName;
    }

    private function recordReview(
        Admin $admin,
        P2pMerchant $merchant,
        P2pMerchantStatus $status,
        ?string $note,
        bool $requiredNote = false,
    ): P2pMerchant {
        $merchant->forceFill([
            'status' => $status,
            'reviewed_by' => $admin->getKey(),
            'reviewed_at' => now(),
            'review_note' => $this->normalizeNote($note, $requiredNote),
        ])->save();

        return $merchant->refresh();
    }

    private function normalizeNote(?string $note, bool $required): ?string
    {
        $note = $note === null ? null : trim($note);

        if (($required && ($note === null || $note === '')) || ($note !== null && mb_strlen($note) > 300)) {
            throw ValidationException::withMessages([
                'review_note' => $required
                    ? __('A review note of at most 300 characters is required.')
                    : __('The review note may not exceed 300 characters.'),
            ]);
        }

        return $note === '' ? null : $note;
    }
}
