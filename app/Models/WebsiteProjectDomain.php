<?php

namespace App\Models;

use App\Enums\WebsiteProjectDomainStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebsiteProjectDomain extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => WebsiteProjectDomainStatus::class,
            'name_servers' => 'array',
            'auto_renew' => 'boolean',
            'registered_at' => 'datetime',
            'expires_at' => 'datetime',
            'ssl_expires_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(WebsiteProject::class, 'website_project_id');
    }

    public function managedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'managed_by_admin_id');
    }
}
