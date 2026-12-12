<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class P2pAssetNetwork extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'min_confirmations' => 'integer',
            'min_amount' => 'decimal:18',
            'is_active' => 'boolean',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(P2pAsset::class, 'p2p_asset_id');
    }

    public function network(): BelongsTo
    {
        return $this->belongsTo(P2pNetwork::class, 'p2p_network_id');
    }
}
