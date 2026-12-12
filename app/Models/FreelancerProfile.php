<?php

namespace App\Models;

use App\Enums\FreelancerProfileStatus;
use App\Enums\ServiceType;
use App\Models\Concerns\HasDisplayMedia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FreelancerProfile extends Model
{
    use HasDisplayMedia;

    protected $guarded = [
        'id',
        'user_id',
        'status',
        'reviewed_by',
        'review_note',
        'submitted_at',
        'reviewed_at',
    ];

    protected $hidden = ['review_note'];

    protected function casts(): array
    {
        return [
            'skills' => 'array',
            'languages' => 'array',
            'portfolio_links' => 'array',
            'status' => FreelancerProfileStatus::class,
            'is_accepting_orders' => 'boolean',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'country_code', 'iso2');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'reviewed_by');
    }

    public function services(): HasMany
    {
        return $this->hasMany(Product::class, 'seller_id', 'user_id')
            ->whereHas('category', fn (Builder $query) => $query
                ->where('service_type', ServiceType::Freelance->value));
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(OrderReview::class, 'seller_id', 'user_id')
            ->where('service_type', ServiceType::Freelance->value);
    }
}
