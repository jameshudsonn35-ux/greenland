<?php

namespace App\Services\Websites;

use App\Enums\WebsiteProjectEventActorType;
use App\Enums\WebsiteProjectKind;
use App\Enums\WebsiteProjectStatus;
use App\Enums\WebsiteQuotationStatus;
use App\Models\Admin;
use App\Models\WebsiteProject;
use App\Models\WebsiteProjectEvent;
use App\Models\WebsiteQuotation;
use App\Support\Marketplace\MoneyFormatter;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class WebsiteQuotationService
{
    /**
     * @param array{
     *   scope: string, deliverables: string, development_price: string,
     *   additional_price: ?string, discount_price: ?string, delivery_days: int,
     *   revision_limit: int, support_terms: ?string, payment_terms: ?string,
     *   customer_note: ?string
     * } $data
     */
    public function send(Admin $admin, WebsiteProject $project, array $data): WebsiteQuotation
    {
        abort_unless($admin->can('website-quotations.send'), 403);

        return DB::transaction(function () use ($admin, $project, $data): WebsiteQuotation {
            $project = WebsiteProject::query()->lockForUpdate()->findOrFail($project->getKey());
            abort_unless($project->kind === WebsiteProjectKind::Custom, 404);

            if (! in_array($project->status, [
                WebsiteProjectStatus::Submitted,
                WebsiteProjectStatus::UnderReview,
                WebsiteProjectStatus::NeedsInformation,
                WebsiteProjectStatus::QuotationPreparation,
                WebsiteProjectStatus::QuoteSent,
            ], true)) {
                throw ValidationException::withMessages([
                    'quotation' => __('This project is not ready for a quotation.'),
                ]);
            }

            $decimals = MoneyFormatter::currency($project->currency_code)->decimals;
            $development = $this->minorAmount((string) ($data['development_price'] ?? ''), $decimals);
            $additional = $this->minorAmount((string) ($data['additional_price'] ?? '0') ?: '0', $decimals);
            $discount = $this->minorAmount((string) ($data['discount_price'] ?? '0') ?: '0', $decimals);
            $total = $development + $additional - $discount;

            if ($development < 1 || $discount > $development + $additional || $total < 1) {
                throw ValidationException::withMessages([
                    'data.development_price' => __('The quotation must have a positive total and discount cannot exceed its charges.'),
                ]);
            }

            WebsiteQuotation::query()
                ->where('website_project_id', $project->getKey())
                ->whereIn('status', [WebsiteQuotationStatus::Sent->value, WebsiteQuotationStatus::Viewed->value])
                ->update(['status' => WebsiteQuotationStatus::Superseded->value, 'updated_at' => now()]);

            $now = now();
            $quotation = WebsiteQuotation::query()->create([
                'reference' => $this->reference(),
                'website_project_id' => $project->getKey(),
                'created_by_admin_id' => $admin->getKey(),
                'version' => ((int) WebsiteQuotation::query()
                    ->where('website_project_id', $project->getKey())
                    ->max('version')) + 1,
                'status' => WebsiteQuotationStatus::Sent,
                'scope' => $data['scope'],
                'deliverables' => array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $data['deliverables']) ?: []))),
                'development_minor' => $development,
                'additional_minor' => $additional,
                'discount_minor' => $discount,
                'total_minor' => $total,
                'currency_code' => $project->currency_code,
                'delivery_days' => (int) $data['delivery_days'],
                'revision_limit' => (int) $data['revision_limit'],
                'support_terms' => $data['support_terms'] ?: null,
                'payment_terms' => $data['payment_terms'] ?: null,
                'customer_note' => $data['customer_note'] ?: null,
                'expires_at' => $now->copy()->addDays(7),
                'sent_at' => $now,
            ]);

            $project->forceFill([
                'status' => WebsiteProjectStatus::QuoteSent,
                'assigned_admin_id' => $project->assigned_admin_id ?? $admin->getKey(),
                'last_activity_at' => $now,
            ])->save();

            WebsiteProjectEvent::query()->create([
                'website_project_id' => $project->getKey(),
                'actor_admin_id' => $admin->getKey(),
                'actor_type' => WebsiteProjectEventActorType::Admin,
                'type' => 'quotation_sent',
                'message' => __('A quotation is ready for your review.'),
                'is_customer_visible' => true,
                'metadata' => ['quotation_reference' => $quotation->reference, 'version' => $quotation->version],
                'created_at' => $now,
            ]);

            return $quotation;
        });
    }

    private function minorAmount(string $amount, int $decimals): int
    {
        $precisionPattern = $decimals === 0
            ? '/^\d{1,8}$/'
            : '/^\d{1,8}(?:\.\d{1,'.$decimals.'})?$/';

        if (preg_match($precisionPattern, $amount) !== 1) {
            throw ValidationException::withMessages([
                'data.development_price' => __('Enter a valid non-negative amount using the currency precision.'),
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
            $reference = 'WQ'.Str::upper(Str::random(12));
        } while (WebsiteQuotation::query()->where('reference', $reference)->exists());

        return $reference;
    }
}
