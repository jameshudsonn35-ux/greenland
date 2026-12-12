<?php

namespace App\Models;

use App\Enums\UserDeviceStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UserDevice extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['device_identifier_hash', 'last_ip_address', 'last_user_agent'];

    protected function casts(): array
    {
        return [
            'status' => UserDeviceStatus::class,
            'first_seen_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'trusted_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<UserSecurityEvent, $this> */
    public function securityEvents(): HasMany
    {
        return $this->hasMany(UserSecurityEvent::class);
    }
}
