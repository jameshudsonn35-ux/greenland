<?php

namespace App\Services\Websites;

use App\Enums\ServiceType;
use App\Enums\WebsiteProjectEventActorType;
use App\Enums\WebsiteProjectKind;
use App\Enums\WebsiteProjectStatus;
use App\Models\Category;
use App\Models\Currency;
use App\Models\User;
use App\Models\WebsiteProject;
use App\Models\WebsiteProjectEvent;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class WebsiteRequestService
{
    /**
     * @param array{
     *   name: string, business_name: ?string, website_type: string, description: string,
     *   expected_pages: ?int, reference_urls: list<string>, preferred_colors: ?string,
     *   budget_min: ?string, budget_max: ?string, currency_code: string,
     *   preferred_delivery_date: ?string, customer_notes: ?string
     * } $data
     */
    public function submit(User $user, array $data, string $idempotencyKey): WebsiteProject
    {
        if (preg_match('/^[0-9a-f-]{36}$/i', $idempotencyKey) !== 1) {
            throw ValidationException::withMessages([
                'request' => __('This request could not be submitted. Please refresh and try again.'),
            ]);
        }

        $existing = WebsiteProject::query()
            ->where('user_id', $user->getKey())
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $key = 'website-request:user:'.$user->getKey();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'request' => __('Too many website requests. Please try again in :seconds seconds.', [
                    'seconds' => RateLimiter::availableIn($key),
                ]),
            ]);
        }

        RateLimiter::hit($key, 60);

        return DB::transaction(function () use ($user, $data, $idempotencyKey): WebsiteProject {
            User::query()->lockForUpdate()->findOrFail($user->getKey());

            $existing = WebsiteProject::query()
                ->where('user_id', $user->getKey())
                ->where('idempotency_key', $idempotencyKey)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $category = Category::query()
                ->where('slug', 'website-services')
                ->where('service_type', ServiceType::WebsiteTemplate->value)
                ->where('is_active', true)
                ->first();

            $currency = Currency::query()
                ->where('code', strtoupper($data['currency_code']))
                ->where('is_active', true)
                ->first();

            if ($category === null || $currency === null) {
                throw ValidationException::withMessages([
                    'request' => __('Website requests are temporarily unavailable. Please try again later.'),
                ]);
            }

            $budgetMin = $this->minorAmount($data['budget_min'], (int) $currency->decimal_places, 'budgetMin');
            $budgetMax = $this->minorAmount($data['budget_max'], (int) $currency->decimal_places, 'budgetMax');

            if ($budgetMin !== null && $budgetMax !== null && $budgetMax < $budgetMin) {
                throw ValidationException::withMessages([
                    'budgetMax' => __('The maximum budget must be at least the minimum budget.'),
                ]);
            }

            $now = now();
            $project = WebsiteProject::query()->create([
                'reference' => $this->reference(),
                'kind' => WebsiteProjectKind::Custom,
                'user_id' => $user->getKey(),
                'category_id' => $category->getKey(),
                'name' => $data['name'],
                'business_name' => $data['business_name'],
                'website_type' => $data['website_type'],
                'description' => $data['description'],
                'expected_pages' => $data['expected_pages'],
                'reference_urls' => $data['reference_urls'],
                'preferred_colors' => $data['preferred_colors'],
                'budget_min_minor' => $budgetMin,
                'budget_max_minor' => $budgetMax,
                'currency_code' => $currency->code,
                'preferred_delivery_date' => $data['preferred_delivery_date'],
                'customer_notes' => $data['customer_notes'],
                'status' => WebsiteProjectStatus::Submitted,
                'submitted_at' => $now,
                'last_activity_at' => $now,
                'idempotency_key' => $idempotencyKey,
            ]);

            WebsiteProjectEvent::query()->create([
                'website_project_id' => $project->getKey(),
                'actor_user_id' => $user->getKey(),
                'actor_type' => WebsiteProjectEventActorType::Customer,
                'type' => 'custom_website_requested',
                'message' => __('Custom website request submitted for review.'),
                'is_customer_visible' => true,
                'created_at' => $now,
            ]);

            return $project;
        });
    }

    private function minorAmount(?string $amount, int $decimals, string $field): ?int
    {
        if ($amount === null || $amount === '') {
            return null;
        }

        $precisionPattern = $decimals === 0
            ? '/^\d{1,8}$/'
            : '/^\d{1,8}(?:\.\d{1,'.$decimals.'})?$/';

        if (preg_match($precisionPattern, $amount) !== 1) {
            throw ValidationException::withMessages([
                $field => __('Enter an amount using the selected currency precision.'),
            ]);
        }

        $scaled = BigDecimal::of($amount)
            ->toScale($decimals, RoundingMode::Unnecessary)
            ->withPointMovedRight($decimals);

        return (int) (string) $scaled->getIntegralPart();
    }

    private function reference(): string
    {
        do {
            $reference = 'WEB'.Str::upper(Str::random(13));
        } while (WebsiteProject::query()->where('reference', $reference)->exists());

        return $reference;
    }
}
