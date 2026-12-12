<?php

namespace App\Models;

use App\Enums\WebsiteProjectDeploymentEnvironment;
use App\Enums\WebsiteProjectDeploymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebsiteProjectDeployment extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'environment' => WebsiteProjectDeploymentEnvironment::class,
            'status' => WebsiteProjectDeploymentStatus::class,
            'metadata' => 'array',
            'deployed_at' => 'datetime',
            'last_checked_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(WebsiteProject::class, 'website_project_id');
    }

    public function deployedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'deployed_by_admin_id');
    }
}
