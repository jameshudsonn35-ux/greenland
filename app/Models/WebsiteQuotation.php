<?php

namespace App\Models;

use App\Enums\WebsiteQuotationStatus;
use App\Support\Marketplace\MoneyFormatter;
use App\Support\Money\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebsiteQuotation extends Model
{
    private const FROZEN_FIELDS = [
        'reference',
        'website_project_id',
        'created_by_admin_id',
        'version',
        'scope',
        'deliverables',
        'feature_breakdown',
        'development_minor',
        'additional_minor',
        'discount_minor',
        'total_minor',
        'currency_code',
        'delivery_days',
        'revision_limit',
        'support_terms',
        'payment_terms',
        'customer_note',
        'expires_at',
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => WebsiteQuotationStatus::class,
            'deliverables' => 'array',
            'feature_breakdown' => 'array',
            'development_minor' => 'integer',
            'additional_minor' => 'integer',
            'discount_minor' => 'integer',
            'total_minor' => 'integer',
            'expires_at' => 'datetime',
            'sent_at' => 'datetime',
            'viewed_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(WebsiteProject::class, 'website_project_id');
    }

    public function createdByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by_admin_id');
    }

    public function formattedTotal(): string
    {
        $currency = MoneyFormatter::currency($this->currency_code);

        return (new Money(
            (int) $this->total_minor,
            strtoupper($this->currency_code),
            $currency->decimals,
            $currency->symbol,
        ))->format();
    }

    protected static function booted(): void
    {
        static::updating(function (self $quotation): void {
            if (
                $quotation->getRawOriginal('status') !== WebsiteQuotationStatus::Draft->value
                && $quotation->isDirty(self::FROZEN_FIELDS)
            ) {
                throw new \LogicException('A sent quotation cannot be edited. Create a new version instead.');
            }
        });
    }
}
