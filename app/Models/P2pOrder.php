<?php

namespace App\Models;

use App\Enums\P2pChainStatus;
use App\Enums\P2pOrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class P2pOrder extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['receive_address', 'tx_hash'];

    protected function casts(): array
    {
        return [
            'status' => P2pOrderStatus::class,
            'chain_status' => P2pChainStatus::class,
            'price' => 'decimal:8',
            'quantity' => 'decimal:18',
            'fiat_amount' => 'decimal:8',
            'fee_amount' => 'decimal:8',
            'chain_confirmations' => 'integer',
            'ad_snapshot' => 'array',
            'chain_checked_at' => 'datetime',
            'expires_at' => 'datetime',
            'confirm_by' => 'datetime',
            'crypto_sent_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function ad(): BelongsTo
    {
        return $this->belongsTo(P2pAd::class, 'p2p_ad_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(P2pAsset::class, 'p2p_asset_id');
    }

    public function network(): BelongsTo
    {
        return $this->belongsTo(P2pNetwork::class, 'p2p_network_id');
    }

    public function fiatCurrency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'fiat_currency', 'code');
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function merchantUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'merchant_id');
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(P2pMerchant::class, 'merchant_id', 'user_id');
    }

    public function dispute(): HasOne
    {
        return $this->hasOne(OrderDispute::class, 'order_id', 'order_id');
    }
}
