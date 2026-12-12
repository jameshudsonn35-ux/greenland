<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class WalletAccount extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['ledger_balance' => 'decimal:8', 'allow_negative' => 'boolean', 'version' => 'integer'];
    }

    public function owner(): MorphTo
    {
        return $this->morphTo();
    }

    public function entries(): HasMany
    {
        return $this->hasMany(WalletLedgerEntry::class);
    }
}