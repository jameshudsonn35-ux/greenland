<?php

namespace App\Models;

use App\Enums\WebsiteProjectKind;
use App\Enums\WebsiteProjectStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WebsiteProject extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'kind' => WebsiteProjectKind::class,
            'status' => WebsiteProjectStatus::class,
            'reference_urls' => 'array',
            'package_snapshot' => 'array',
            'admin_template_snapshot' => 'array',
            'expected_pages' => 'integer',
            'budget_min_minor' => 'integer',
            'budget_max_minor' => 'integer',
            'revisions_used' => 'integer',
            'revision_limit' => 'integer',
            'preferred_delivery_date' => 'date',
            'submitted_at' => 'datetime',
            'paid_at' => 'datetime',
            'started_at' => 'datetime',
            'expected_delivery_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'last_activity_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function servicePackage(): BelongsTo
    {
        return $this->belongsTo(WebsiteServicePackage::class, 'website_service_package_id');
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function adminServiceTemplate(): BelongsTo
    {
        return $this->belongsTo(AdminServiceTemplate::class);
    }

    public function assignedAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'assigned_admin_id');
    }

    public function acceptedQuotation(): BelongsTo
    {
        return $this->belongsTo(WebsiteQuotation::class, 'accepted_quotation_id');
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(WebsiteQuotation::class)->orderBy('version');
    }

    public function requirements(): HasMany
    {
        return $this->hasMany(WebsiteProjectRequirement::class)->orderBy('sort_order');
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(WebsiteProjectMilestone::class)->orderBy('sort_order');
    }

    public function deliverables(): HasMany
    {
        return $this->hasMany(WebsiteProjectDeliverable::class);
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(WebsiteProjectRevision::class)->orderBy('revision_number');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(WebsiteProjectMessage::class)->orderBy('id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(WebsiteProjectFile::class);
    }

    public function domains(): HasMany
    {
        return $this->hasMany(WebsiteProjectDomain::class);
    }

    public function deployments(): HasMany
    {
        return $this->hasMany(WebsiteProjectDeployment::class)->orderByDesc('id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(WebsiteProjectEvent::class)->orderBy('id');
    }
}
