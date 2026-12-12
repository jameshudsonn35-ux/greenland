<?php

namespace App\Livewire\Identity;

use App\Enums\KycSubjectType;
use App\Enums\KycVerificationStatus;
use App\Models\KycLevel;
use App\Models\KycVerification;
use App\Models\Provider;
use App\Models\ProviderCapability;
use App\Models\User;
use App\Services\Identity\ManualKycSubmissionService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts.app', ['title' => 'Identity verification'])]
class Verification extends Component
{
    use WithFileUploads;

    private const DOCUMENT_TYPES = [
        'identity_document' => [
            'label' => 'Government-issued identity document',
            'description' => 'Upload a clear photo or scan. Accepted formats: JPG, PNG, or PDF.',
            'accept' => '.jpg,.jpeg,.png,.pdf',
            'rules' => ['file', 'mimes:jpg,jpeg,png,pdf', 'extensions:jpg,jpeg,png,pdf', 'max:10240'],
        ],
        'selfie' => [
            'label' => 'Clear selfie',
            'description' => 'Use a recent, well-lit photo of your face. Accepted formats: JPG, PNG, or WEBP.',
            'accept' => '.jpg,.jpeg,.png,.webp',
            'rules' => ['image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:10240'],
        ],
    ];

    #[Locked]
    public string $scope = 'personal';

    /** @var array<string, TemporaryUploadedFile> */
    public array $uploads = [];

    public function mount(string $scope = 'personal'): void
    {
        abort_unless(in_array($scope, ['personal', 'business'], true), 404);

        $this->scope = $scope;
        $this->ensureScopeAccess($this->currentUser());
    }

    public function submit(ManualKycSubmissionService $submission): void
    {
        $user = $this->currentUser();
        $this->ensureScopeAccess($user);
        $level = $this->activeLevel();

        if ($level === null) {
            $this->addError('uploads', __('Identity verification is not configured right now. Please contact support.'));

            return;
        }

        if ($this->activeProvider($level) !== null) {
            $this->addError('uploads', __('A verification provider is active, but its secure flow is unavailable. Please contact support.'));

            return;
        }

        if (! $level->manual_fallback_enabled) {
            $this->addError('uploads', __('Identity verification is temporarily unavailable. Please try again later.'));

            return;
        }

        $requirements = $this->requiredDocuments($level);

        if ($requirements->isEmpty() || $requirements->count() !== count($level->requirements ?? [])) {
            $this->addError('uploads', __('The configured document requirements are unavailable. Please contact support.'));

            return;
        }

        $latestCase = $user->kycVerifications()
            ->where('subject_type', $this->subjectType()->value)
            ->latest('id')
            ->first();

        if (! $this->canStartAnotherAttempt($latestCase)) {
            $this->addError('uploads', __('Your verification is already approved or being reviewed.'));

            return;
        }

        $rules = [];

        foreach ($requirements as $requirement) {
            $rules['uploads.'.$requirement['key']] = array_merge(
                ['required'],
                $requirement['rules'],
            );
        }

        $validated = $this->validate($rules);

        $submission->submit(
            $user,
            $this->subjectType(),
            $level,
            $validated['uploads'],
        );

        $this->reset('uploads');
        session()->flash('success', __('Your documents have been submitted for review. We will update your verification status here.'));
    }

    public function render(): View
    {
        $user = $this->currentUser();
        $canAccessBusinessVerification = $this->ensureScopeAccess($user);
        $level = $this->activeLevel();
        $subjectType = $this->subjectType();
        $requirements = $this->requiredDocuments($level);
        $history = $user->kycVerifications()
            ->where('subject_type', $subjectType->value)
            ->latest('id')
            ->limit(5)
            ->get();
        $case = $history->first();
        $provider = $level === null ? null : $this->activeProvider($level);
        $canStartAnotherAttempt = $this->canStartAnotherAttempt($case);
        $requirementsConfigured = $level !== null
            && $requirements->isNotEmpty()
            && $requirements->count() === count($level->requirements ?? []);
        $canSubmit = $level !== null
            && $requirementsConfigured
            && $level->manual_fallback_enabled
            && $provider === null
            && $canStartAnotherAttempt;

        return view('livewire.identity.verification', [
            'case' => $case,
            'history' => $history,
            'level' => $level,
            'scopeLabel' => $subjectType === KycSubjectType::Business ? __('Business verification') : __('Personal verification'),
            'status' => $this->caseStatus($case),
            'statusCopy' => $this->statusCopy($this->caseStatus($case)),
            'requirements' => $requirements,
            'requirementsConfigured' => $requirementsConfigured,
            'provider' => $provider,
            'canSubmit' => $canSubmit,
            'canAccessBusinessVerification' => $canAccessBusinessVerification,
            'unavailableMessage' => $canStartAnotherAttempt
                ? $this->unavailableMessage($level, $provider, $requirementsConfigured)
                : '',
        ]);
    }

    private function ensureScopeAccess(User $user): bool
    {
        if ($this->scope !== KycSubjectType::Business->value) {
            return false;
        }

        abort_unless(
            $user->activeSellerSubscription() !== null && $user->sellerProfile()->exists(),
            404,
        );

        return true;
    }

    private function currentUser(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }

    private function subjectType(): KycSubjectType
    {
        return $this->scope === 'business'
            ? KycSubjectType::Business
            : KycSubjectType::Individual;
    }

    private function activeLevel(): ?KycLevel
    {
        return KycLevel::query()
            ->where('is_active', true)
            ->orderBy('level')
            ->first();
    }

    private function activeProvider(KycLevel $level): ?Provider
    {
        $capability = ProviderCapability::query()
            ->where('capability', 'kyc')
            ->where('country_code', '*')
            ->where('is_enabled', true)
            ->where('is_default', true)
            ->whereHas('provider', function (Builder $query) use ($level): void {
                $query->where('slug', $level->provider)
                    ->where('is_enabled', true)
                    ->where('in_maintenance', false)
                    ->whereIn('health_status', ['healthy', 'degraded'])
                    ->whereNotNull('commercial_approved_at')
                    ->whereNotNull('adapter_class')
                    ->whereHas('accounts', fn (Builder $accounts): Builder => $accounts->where('status', 'valid'));
            })
            ->with('provider')
            ->first();

        $provider = $capability?->provider;

        return $provider !== null && class_exists((string) $provider->adapter_class)
            ? $provider
            : null;
    }

    /**
     * @return Collection<int, array{
     *     key: string,
     *     label: string,
     *     description: string,
     *     accept: string,
     *     rules: array{string, string, string, string}
     * }>
     */
    private function requiredDocuments(?KycLevel $level): Collection
    {
        if ($level === null) {
            return collect();
        }

        $requirements = $level->requirements ?? [];
        $documents = [];

        foreach (array_values(array_unique($requirements)) as $type) {
            if ($type === 'identity_document') {
                $documents[] = [
                    'key' => 'identity_document',
                    ...self::DOCUMENT_TYPES['identity_document'],
                ];
            } elseif ($type === 'selfie') {
                $documents[] = [
                    'key' => 'selfie',
                    ...self::DOCUMENT_TYPES['selfie'],
                ];
            }
        }

        return collect($documents);
    }

    private function canStartAnotherAttempt(?KycVerification $case): bool
    {
        if ($case === null) {
            return true;
        }

        if ($case->isApproved()) {
            return false;
        }

        return ! in_array($case->status, [
            KycVerificationStatus::Pending,
            KycVerificationStatus::Submitted,
            KycVerificationStatus::InReview,
        ], true);
    }

    private function caseStatus(?KycVerification $case): string
    {
        if ($case === null) {
            return KycVerificationStatus::NotStarted->value;
        }

        if ($case->status === KycVerificationStatus::Approved && ! $case->isApproved()) {
            return KycVerificationStatus::Expired->value;
        }

        return $case->status->value;
    }

    /**
     * @return array{title: string, description: string, tone: string}
     */
    private function statusCopy(string $status): array
    {
        return match ($status) {
            'pending', 'submitted' => [
                'title' => __('Submission received'),
                'description' => __('Your documents are in the queue. You do not need to submit them again.'),
                'tone' => 'bg-warning/10 text-warning',
            ],
            'in_review' => [
                'title' => __('In review'),
                'description' => __('Our review team is checking your submission. We will update this page when there is a decision.'),
                'tone' => 'bg-info/10 text-info',
            ],
            'approved' => [
                'title' => __('Verified'),
                'description' => __('This account has a current identity verification approval.'),
                'tone' => 'bg-success/10 text-success',
            ],
            'rejected' => [
                'title' => __('Not approved'),
                'description' => __('This attempt was not approved. Review the guidance below and submit again when ready.'),
                'tone' => 'bg-danger/10 text-danger',
            ],
            'requires_more_info' => [
                'title' => __('More information needed'),
                'description' => __('Please submit the required documents again so the review can continue.'),
                'tone' => 'bg-warning/10 text-warning',
            ],
            'expired' => [
                'title' => __('Expired'),
                'description' => __('This verification has expired. Submit a new attempt to verify this account again.'),
                'tone' => 'bg-surface-2 text-muted',
            ],
            'error' => [
                'title' => __('Unable to verify'),
                'description' => __('A technical issue prevented this attempt from completing. You can safely try again.'),
                'tone' => 'bg-danger/10 text-danger',
            ],
            'canceled' => [
                'title' => __('Canceled'),
                'description' => __('This attempt was canceled. You can submit a new verification when ready.'),
                'tone' => 'bg-surface-2 text-muted',
            ],
            default => [
                'title' => __('Not verified'),
                'description' => __('Submit the documents configured for this account when you are ready.'),
                'tone' => 'bg-surface-2 text-muted',
            ],
        };
    }

    private function unavailableMessage(?KycLevel $level, ?Provider $provider, bool $requirementsConfigured): string
    {
        if ($level === null) {
            return __('Identity verification is not configured right now. Please contact support.');
        }

        if ($provider !== null) {
            return __(':provider is active, but its secure verification flow is unavailable here. Please contact support.', [
                'provider' => $provider->name,
            ]);
        }

        if (! $level->manual_fallback_enabled) {
            return __('Identity verification is temporarily unavailable. Please try again later.');
        }

        if (! $requirementsConfigured) {
            return __('The configured document requirements are unavailable. Please contact support.');
        }

        return '';
    }
}
