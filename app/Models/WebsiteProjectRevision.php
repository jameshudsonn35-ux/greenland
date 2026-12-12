<?php

namespace App\Models;

use App\Enums\WebsiteProjectRevisionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebsiteProjectRevision extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => WebsiteProjectRevisionStatus::class,
            'requested_at' => 'datetime',
            'started_at' => 'datetime',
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

    public function requestedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_user_id');
    }

    public function handledByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'handled_by_admin_id');
    }
}
