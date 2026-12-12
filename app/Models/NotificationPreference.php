<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class NotificationPreference extends Model
{
    protected $fillable = ['notifiable_type', 'notifiable_id', 'category', 'database', 'mail', 'sms', 'push'];

    protected function casts(): array
    {
        return ['database' => 'boolean', 'mail' => 'boolean', 'sms' => 'boolean', 'push' => 'boolean'];
    }

    public function notifiable(): MorphTo
    {
        return $this->morphTo();
    }
}