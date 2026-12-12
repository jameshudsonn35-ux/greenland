<?php

namespace App\Models;

use App\Enums\NumberMessageSource;
use App\Models\Concerns\BelongsToActivationOrRental;
use App\Models\Concerns\ImmutableRecord;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class NumberMessage extends Model
{
    use BelongsToActivationOrRental;
    use ImmutableRecord;

    public const UPDATED_AT = null;

    protected $fillable = [
        'number_activation_id',
        'number_rental_id',
        'provider_message_ref',
        'source',
        'sender',
        'message_body',
        'code',
        'content_hash',
        'received_at',
        'retention_expires_at',
    ];

    protected $hidden = ['sender', 'message_body', 'code', 'content_hash'];

    protected function casts(): array
    {
        return [
            'source' => NumberMessageSource::class,
            'sender' => 'encrypted',
            'message_body' => 'encrypted',
            'code' => 'encrypted',
            'received_at' => 'datetime',
            'retention_expires_at' => 'datetime',
        ];
    }

    public static function contentHash(?string $code, ?string $body, ?string $providerRef): string
    {
        return hash_hmac(
            'sha256',
            implode("\x1F", [$code ?? '', $body ?? '', $providerRef ?? '']),
            (string) config('app.key')
        );
    }

    public function scopeRetentionExpired(Builder $query): Builder
    {
        return $query->whereNotNull('retention_expires_at')->where('retention_expires_at', '<', now());
    }
}
