<?php

namespace App\Models;

use App\Enums\WebsiteProjectMilestoneStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WebsiteProjectMilestone extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => WebsiteProjectMilestoneStatus::class,
            'started_at' => 'datetime',
            'due_at' => 'datetime',
            'completed_at' => 'datetime',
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

    public function deliverables(): HasMany
    {
        return $this->hasMany(WebsiteProjectDeliverable::class, 'website_project_milestone_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(WebsiteProjectRevision::class, 'website_project_milestone_id');
    }
}
