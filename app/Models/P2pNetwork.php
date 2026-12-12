<?php

namespace App\Models;

use App\Models\Concerns\HasDisplayMedia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

class P2pNetwork extends Model
{
    use HasDisplayMedia;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (P2pNetwork $network): void {
            foreach (['address_pattern', 'tx_pattern'] as $attribute) {
                $pattern = (string) $network->getAttribute($attribute);

                if ($pattern === '' || @preg_match('~'.$pattern.'~', '') === false) {
                    throw new InvalidArgumentException("Invalid P2P network regex for {$attribute}.");
                }
            }
        });
    }

    public function assetNetworks(): HasMany
    {
        return $this->hasMany(P2pAssetNetwork::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function validAddress(string $address): bool
    {
        return @preg_match('~'.$this->address_pattern.'~', $address) === 1;
    }

    public function validTx(string $hash): bool
    {
        return @preg_match('~'.$this->tx_pattern.'~', $hash) === 1;
    }

    public function explorerUrl(string $hash): ?string
    {
        return $this->explorer_tx_url
            ? str_replace('{hash}', rawurlencode($hash), $this->explorer_tx_url)
            : null;
    }
}
