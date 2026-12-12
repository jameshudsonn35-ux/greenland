<?php

namespace App\Models;

use App\Enums\KycDocumentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KycDocument extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['document_number', 'file_path', 'provider_document_id', 'extracted_data'];

    protected function casts(): array
    {
        return [
            'status' => KycDocumentStatus::class,
            'document_number' => 'encrypted',
            'extracted_data' => 'encrypted:array',
            'expires_on' => 'date',
        ];
    }

    /** @return BelongsTo<KycVerification, $this> */
    public function verification(): BelongsTo
    {
        return $this->belongsTo(KycVerification::class, 'kyc_verification_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
