<?php

namespace App\Models;

use App\Models\Concerns\HasDisplayMedia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class ProviderCapability extends Model
{
    use HasDisplayMedia;

    protected $fillable = [
        'provider_id', 'capability', 'country_code', 'currency_code',
        'is_enabled', 'is_default', 'default_slot', 'priority', 'restrictions', 'checked_at',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'is_default' => 'boolean',
            'restrictions' => 'array',
            'checked_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Provider, $this> */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    /**
     * Make this capability the default for its capability+country, atomically.
     * Writes an immutable audit row. A reason is required.
     */
    public function makeDefault(?Admin $admin, string $reason, ?string $ip = null): void
    {
        if (trim($reason) === '') {
            throw new \InvalidArgumentException('A reason is required to change the default provider.');
        }

        DB::transaction(function () use ($admin, $reason, $ip) {
            // Lock all rows for this capability+country to prevent two simultaneous switches.
            $rows = static::query()
                ->where('capability', $this->capability)
                ->where('country_code', $this->country_code)
                ->lockForUpdate()
                ->get();

            $target = $rows->firstWhere('id', $this->id);

            if (! $target || ! $target->is_enabled || ! $target->provider->isUsable()) {
                throw new \RuntimeException('Target provider is not enabled or usable.');
            }

            $current = $rows->firstWhere('is_default', true);
            if ($current && $current->id === $target->id) {
                return;
            }

            // Clear first so the unique default_slot never collides.
            if ($current) {
                $current->forceFill(['is_default' => false, 'default_slot' => null])->save();
            }

            $target->forceFill([
                'is_default' => true,
                'default_slot' => $target->capability.':'.$target->country_code,
            ])->save();

            ProviderDefaultChange::create([
                'capability' => $target->capability,
                'country_code' => $target->country_code,
                'from_provider_id' => $current?->provider_id,
                'to_provider_id' => $target->provider_id,
                'admin_id' => $admin?->id,
                'reason' => $reason,
                'ip_address' => $ip,
            ]);
        });
    }
}
