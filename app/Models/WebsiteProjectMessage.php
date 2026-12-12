<?php

namespace App\Models;

use App\Enums\WebsiteProjectMessageSenderType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WebsiteProjectMessage extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'sender_type' => WebsiteProjectMessageSenderType::class,
            'is_internal' => 'boolean',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(WebsiteProject::class, 'website_project_id');
    }

    public function senderUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_user_id');
    }

    public function senderAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'sender_admin_id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(WebsiteProjectFile::class, 'website_project_message_id');
    }
}
