<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WebsiteProjectDeliverable extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'delivered_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(WebsiteProject::class, 'website_project_id');
    }

    public function milestone(): BelongsTo
    {
        return $this->belongsTo(WebsiteProjectMilestone::class, 'website_project_milestone_id');
    }

    public function createdByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by_admin_id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(WebsiteProjectFile::class, 'website_project_deliverable_id');
    }
}
