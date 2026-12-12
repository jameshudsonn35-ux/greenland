<?php

namespace App\Support\Marketplace;

final readonly class Listing
{
    public function __construct(
        public int $id,
        public string $slug,
        public string $title,
        public ?string $summary,
        public ?string $description,
        public ?string $terms,
        public ?string $platform,
        public string $fulfillmentMode,
        public ?string $deliveryEstimate,
        public string $price,
        public string $priceLabel,
        public ?string $compareAtLabel,
        public ?int $discountPercent,
        public string $currency,
        public ?int $stock,
        public bool $featured,
        public ?string $badge,
        public float $rating,
        public int $reviews,
        public int $sales,
        public ?int $sellerId,
        public ?string $sellerName,
        public int $categoryId,
        public string $categoryName,
        public string $categorySlug,
        public ?string $imageUrl,
        public ?string $imageAlt,
        public int $minQuantity,
        public ?int $maxQuantity,
    ) {}

    public static function fromRow(object $row): self
    {
        $price = MoneyMath::normalize($row->price);
        $currency = (string) $row->currency_code;
        $compare = isset($row->compare_at_price) ? MoneyMath::tryDecimal($row->compare_at_price) : null;
        $priceDecimal = MoneyMath::decimal($price);
        $hasDiscount = $compare !== null && $compare->isGreaterThan($priceDecimal) && ! $compare->isZero();

        return new self(
            id: (int) $row->id,
            slug: (string) $row->slug,
            title: (string) $row->title,
            summary: $row->summary ?? null,
            description: $row->description ?? null,
            terms: $row->terms ?? null,
            platform: ($row->platform ?? '') !== '' ? (string) $row->platform : null,
            fulfillmentMode: (string) $row->fulfillment_mode,
            deliveryEstimate: ($row->delivery_estimate ?? '') !== '' ? (string) $row->delivery_estimate : null,
            price: $price,
            priceLabel: MoneyFormatter::format($price, $currency),
            compareAtLabel: $hasDiscount ? MoneyFormatter::format($compare, $currency) : null,
            // display-only badge: floats are acceptable here, never for money
            discountPercent: $hasDiscount ? (int) round((1 - ((float) (string) $priceDecimal / (float) (string) $compare)) * 100) : null,
            currency: $currency,
            stock: $row->stock_quantity !== null ? (int) $row->stock_quantity : null,
            featured: (bool) $row->is_featured,
            badge: ($row->badge ?? '') !== '' ? (string) $row->badge : null,
            rating: (float) $row->rating_avg,
            reviews: (int) $row->reviews_count,
            sales: (int) $row->sales_count,
            sellerId: $row->seller_id !== null ? (int) $row->seller_id : null,
            sellerName: $row->seller_name ?? null,
            categoryId: (int) $row->category_id,
            categoryName: (string) $row->category_name,
            categorySlug: (string) $row->category_slug,
            imageUrl: MarketplaceMedia::forRow($row),
            imageAlt: $row->image_alt ?? null,
            minQuantity: max(1, (int) $row->min_quantity),
            maxQuantity: $row->max_quantity !== null ? (int) $row->max_quantity : null,
        );
    }

    public function isInstant(): bool
    {
        return $this->fulfillmentMode === 'instant_stock';
    }

    public function isSoldOut(): bool
    {
        return $this->stock !== null && $this->stock <= 0;
    }

    public function isGreenlandOperated(): bool
    {
        return $this->sellerId === null;
    }
}