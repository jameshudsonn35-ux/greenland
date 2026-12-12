<?php

namespace App\Models;

use App\Enums\MessageAttachmentScanStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class MessageAttachment extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['disk', 'path', 'checksum'];

    protected function casts(): array
    {
        return [
            'scan_status' => MessageAttachmentScanStatus::class,
            'size_bytes' => 'integer',
            'scanned_at' => 'datetime',
            'retention_until' => 'datetime',
        ];
    }

    /** @return MorphTo<Model, $this> */
    public function messageable(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<User, $this> */
    public function uploadedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_user_id');
    }

    /** @return BelongsTo<Admin, $this> */
    public function uploadedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'uploaded_by_admin_id');
    }
}
