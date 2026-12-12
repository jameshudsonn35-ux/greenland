<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SettingAudit extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'setting_id', 'setting_key', 'admin_id', 'old_value', 'new_value', 'reason', 'ip_address', 'user_agent',
    ];

    public function setting(): BelongsTo
    {
        return $this->belongsTo(Setting::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    // Audit rows are append-only.
    public function save(array $options = []): bool
    {
        if ($this->exists) {
            throw new \LogicException('Setting audits are immutable.');
        }

        return parent::save($options);
    }
}