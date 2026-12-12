<?php

namespace App\Models;

use App\Enums\FreelanceRevisionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FreelanceProjectRevision extends Model
{
    protected $guarded = ['id', 'status'];

    protected function casts(): array
    {
        return [
            'status' => FreelanceRevisionStatus::class,
            'revision_number' => 'integer',
            'requested_at' => 'datetime',
            'responded_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(FreelanceProject::class, 'freelance_project_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }
}
