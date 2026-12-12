<?php

namespace App\Models;

use App\Enums\FreelanceProjectStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FreelanceProject extends Model
{
    protected $guarded = [
        'id',
        'order_item_id',
        'freelancer_profile_id',
        'status',
        'revisions_used',
        'started_at',
        'delivered_at',
        'completed_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => FreelanceProjectStatus::class,
            'requirements' => 'array',
            'requirements_submitted_at' => 'datetime',
            'delivery_due_at' => 'datetime',
            'included_revisions' => 'integer',
            'revisions_used' => 'integer',
            'started_at' => 'datetime',
            'delivered_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<OrderItem, $this> */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    /** @return BelongsTo<FreelancerProfile, $this> */
    public function freelancerProfile(): BelongsTo
    {
        return $this->belongsTo(FreelancerProfile::class);
    }

    /** @return HasMany<FreelanceProjectMilestone, $this> */
    public function milestones(): HasMany
    {
        return $this->hasMany(FreelanceProjectMilestone::class)->orderBy('sort_order');
    }

    /** @return HasMany<FreelanceProjectRevision, $this> */
    public function revisions(): HasMany
    {
        return $this->hasMany(FreelanceProjectRevision::class)->orderBy('revision_number');
    }

    /** @return HasMany<FreelanceProjectProposal, $this> */
    public function proposals(): HasMany
    {
        return $this->hasMany(FreelanceProjectProposal::class)->orderByDesc('version');
    }

    /** @return HasMany<FreelanceProjectDeliverable, $this> */
    public function deliverables(): HasMany
    {
        return $this->hasMany(FreelanceProjectDeliverable::class)->orderByDesc('version');
    }
}
