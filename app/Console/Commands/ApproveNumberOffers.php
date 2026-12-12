<?php

namespace App\Console\Commands;

use App\Enums\NumberOfferReviewStatus;
use App\Models\NumberOffer;
use App\Services\Numbers\NumberPricing;
use Brick\Math\BigDecimal;
use Illuminate\Console\Command;

class ApproveNumberOffers extends Command
{
    protected $signature = 'numbers:approve-offers {ids* : number_offers ids} {--suspend : suspend instead of approve}';

    protected $description = 'Approve (or suspend) number offers after you have reviewed price, route and provider terms.';

    public function handle(NumberPricing $pricing): int
    {
        foreach ($this->argument('ids') as $id) {
            $offer = NumberOffer::query()->with('provider')->find((int) $id);

            if ($offer === null) {
                $this->warn("Offer {$id} not found.");

                continue;
            }

            if ($this->option('suspend')) {
                if ($offer->review_status === NumberOfferReviewStatus::Approved) {
                    $offer->review_status = NumberOfferReviewStatus::Suspended;
                }

                $offer->is_visible = false;
                $offer->save();
                $this->info("Offer {$id} suspended.");

                continue;
            }

            $charge = $pricing->charge((string) $offer->sell_price, (string) $offer->sell_currency);

            if ($offer->provider?->commercial_approved_at === null) {
                $this->error("Offer {$id}: the provider has no commercial_approved_at (written resale permission). Not approved.");

                continue;
            }

            if ($charge === null
                || strtoupper((string) $offer->sell_currency) !== strtoupper((string) $offer->provider_currency)
                || BigDecimal::of($charge)->isLessThanOrEqualTo(BigDecimal::of((string) $offer->provider_cost))) {
                $this->error("Offer {$id}: the price must be in the provider currency and above cost. Not approved.");

                continue;
            }

            if (! $this->confirm("Approve offer {$id}: sell {$charge} {$offer->sell_currency}, cost {$offer->provider_cost}?")) {
                continue;
            }

            if ($offer->review_status === NumberOfferReviewStatus::Draft) {
                $offer->review_status = NumberOfferReviewStatus::PendingReview;
                $offer->save();
            }

            if ($offer->review_status === NumberOfferReviewStatus::PendingReview
                || $offer->review_status === NumberOfferReviewStatus::Suspended) {
                $offer->review_status = NumberOfferReviewStatus::Approved;
            }

            $offer->is_active = true;
            $offer->is_visible = true;
            $offer->save();
            $this->info("Offer {$id} approved and visible.");
        }

        return self::SUCCESS;
    }
}