<?php

namespace App\Services\Identity;

use App\Enums\KycDocumentStatus;
use App\Enums\KycManualReviewStatus;
use App\Enums\KycSubjectType;
use App\Enums\KycVerificationStatus;
use App\Models\KycDocument;
use App\Models\KycLevel;
use App\Models\KycManualReview;
use App\Models\KycVerification;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class ManualKycSubmissionService
{
    /**
     * @param  array<string, UploadedFile>  $documents
     */
    public function submit(
        User $user,
        KycSubjectType $subjectType,
        KycLevel $level,
        array $documents,
    ): KycVerification {
        $requiredTypes = array_values(array_unique(array_filter(
            $level->requirements ?? [],
            fn (string $type): bool => $type !== '',
        )));

        if (
            $requiredTypes === []
            || array_diff($requiredTypes, array_keys($documents)) !== []
            || array_diff(array_keys($documents), $requiredTypes) !== []
        ) {
            throw ValidationException::withMessages([
                'uploads' => __('Please upload each required document.'),
            ]);
        }

        $reference = Str::upper(Str::random(24));
        $storedPaths = [];
        $storedDocuments = [];

        try {
            foreach ($documents as $type => $file) {
                $path = $file->store(
                    "kyc/{$user->getKey()}/{$subjectType->value}/{$reference}",
                    'local',
                );

                if (! is_string($path) || $path === '') {
                    throw new RuntimeException('The identity document could not be stored.');
                }

                $storedPaths[] = $path;
                $realPath = $file->getRealPath();

                if (! is_string($realPath)) {
                    throw new RuntimeException('The uploaded identity document is unavailable.');
                }

                $fileHash = hash_file('sha256', $realPath);

                if (! is_string($fileHash)) {
                    throw new RuntimeException('The uploaded identity document could not be verified.');
                }

                $storedDocuments[] = [
                    'type' => $type,
                    'path' => $path,
                    'hash' => $fileHash,
                    'mime' => $file->getMimeType(),
                ];
            }

            return DB::transaction(function () use ($user, $subjectType, $level, $reference, $documents, $storedDocuments): KycVerification {
                User::query()
                    ->whereKey($user->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $activeLevel = KycLevel::query()
                    ->whereKey($level->getKey())
                    ->where('is_active', true)
                    ->where('manual_fallback_enabled', true)
                    ->first();

                if ($activeLevel === null) {
                    throw ValidationException::withMessages([
                        'uploads' => __('Identity document upload is not available right now. Please try again later.'),
                    ]);
                }

                $currentRequirements = array_values(array_unique(array_filter(
                    $activeLevel->requirements ?? [],
                    fn (string $type): bool => $type !== '',
                )));

                if (
                    $currentRequirements === []
                    || array_diff($currentRequirements, array_keys($documents)) !== []
                    || array_diff(array_keys($documents), $currentRequirements) !== []
                ) {
                    throw ValidationException::withMessages([
                        'uploads' => __('The required documents changed. Refresh this page and submit the current requirements.'),
                    ]);
                }

                $hasOpenVerification = $user->kycVerifications()
                    ->where('subject_type', $subjectType->value)
                    ->whereIn('status', [
                        KycVerificationStatus::Pending->value,
                        KycVerificationStatus::Submitted->value,
                        KycVerificationStatus::InReview->value,
                    ])
                    ->exists();

                if ($hasOpenVerification) {
                    throw ValidationException::withMessages([
                        'uploads' => __('Your verification is already being reviewed. You do not need to submit it again.'),
                    ]);
                }

                $hasCurrentApproval = $user->kycVerifications()
                    ->where('subject_type', $subjectType->value)
                    ->where('status', KycVerificationStatus::Approved->value)
                    ->where(fn ($query) => $query
                        ->whereNull('expires_at')
                        ->orWhere('expires_at', '>', now()))
                    ->exists();

                if ($hasCurrentApproval) {
                    throw ValidationException::withMessages([
                        'uploads' => __('This account already has a current verification approval.'),
                    ]);
                }

                $attempt = (int) $user->kycVerifications()
                    ->where('subject_type', $subjectType->value)
                    ->max('attempts') + 1;

                if ($attempt > 255) {
                    throw ValidationException::withMessages([
                        'uploads' => __('Please contact support to continue your verification.'),
                    ]);
                }

                $verification = KycVerification::query()->create([
                    'reference' => $reference,
                    'user_id' => $user->getKey(),
                    'kyc_level_id' => $activeLevel->getKey(),
                    'subject_type' => $subjectType->value,
                    'provider' => 'manual',
                    'status' => KycVerificationStatus::InReview,
                    'submitted_at' => now(),
                    'attempts' => $attempt,
                ]);

                foreach ($storedDocuments as $document) {
                    KycDocument::query()->create([
                        'kyc_verification_id' => $verification->getKey(),
                        'user_id' => $user->getKey(),
                        'type' => $document['type'],
                        'file_path' => $document['path'],
                        'file_hash' => $document['hash'],
                        'mime' => $document['mime'],
                        'status' => KycDocumentStatus::Pending,
                    ]);
                }

                KycManualReview::query()->create([
                    'kyc_verification_id' => $verification->getKey(),
                    'round' => 1,
                    'status' => KycManualReviewStatus::Pending,
                ]);

                return $verification;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPaths);

            throw $exception;
        }
    }
}
