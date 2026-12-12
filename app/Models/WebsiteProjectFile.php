<?php

namespace App\Models;

use App\Enums\WebsiteProjectFileKind;
use App\Enums\WebsiteProjectFileVisibility;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebsiteProjectFile extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'kind' => WebsiteProjectFileKind::class,
            'visibility' => WebsiteProjectFileVisibility::class,
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(WebsiteProject::class, 'website_project_id');
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(WebsiteProjectMessage::class, 'website_project_message_id');
    }

    public function deliverable(): BelongsTo
    {
        return $this->belongsTo(WebsiteProjectDeliverable::class, 'website_project_deliverable_id');
    }

    public function uploadedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_user_id');
    }

    public function uploadedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'uploaded_by_admin_id');
    }
}
