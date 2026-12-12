<?php

namespace App\Models;

use App\Enums\WebsiteServicePackageLicenseType;
use App\Enums\WebsiteServicePackageStatus;
use App\Models\Concerns\HasDisplayMedia;
use App\Support\Marketplace\MoneyFormatter;
use App\Support\Money\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class WebsiteServicePackage extends Model
{
    use HasDisplayMedia;
    use SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => WebsiteServicePackageStatus::class,
            'license_type' => WebsiteServicePackageLicenseType::class,
            'price_minor' => 'integer',
            'delivery_days' => 'integer',
            'gallery' => 'array',
            'technology_stack' => 'array',
            'features' => 'array',
            'pages' => 'array',
            'deliverables' => 'array',
            'requirements' => 'array',
            'responsive' => 'boolean',
            'admin_dashboard' => 'boolean',
            'source_code_included' => 'boolean',
            'documentation_included' => 'boolean',
            'installation_included' => 'boolean',
            'hosting_included' => 'boolean',
            'domain_included' => 'boolean',
            'is_featured' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function createdByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by_admin_id');
    }

    public function projects(): HasMany
    {
        return $this->hasMany(WebsiteProject::class);
    }

    public function formattedPrice(): string
    {
        $currency = MoneyFormatter::currency((string) $this->currency_code);

        return (new Money(
            (int) $this->price_minor,
            strtoupper((string) $this->currency_code),
            $currency->decimals,
            $currency->symbol,
        ))->format();
    }
}
