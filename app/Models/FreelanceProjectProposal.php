<?php

namespace App\Models;

use App\Enums\FreelanceProposalStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FreelanceProjectProposal extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => FreelanceProposalStatus::class,
            'amount' => 'decimal:8',
            'version' => 'integer',
            'delivery_days' => 'integer',
            'included_revisions' => 'integer',
            'expires_at' => 'datetime',
            'sent_at' => 'datetime',
            'accepted_at' => 'datetime',
            'declined_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<FreelanceProject, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(FreelanceProject::class, 'freelance_project_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
