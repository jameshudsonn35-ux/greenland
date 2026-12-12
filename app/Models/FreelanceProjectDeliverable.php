<?php

namespace App\Models;

use App\Enums\FreelanceDeliverableStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class FreelanceProjectDeliverable extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => FreelanceDeliverableStatus::class,
            'version' => 'integer',
            'submitted_at' => 'datetime',
            'accepted_at' => 'datetime',
            'revision_requested_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<FreelanceProject, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(FreelanceProject::class, 'freelance_project_id');
    }

    /** @return BelongsTo<FreelanceProjectMilestone, $this> */
    public function milestone(): BelongsTo
    {
        return $this->belongsTo(FreelanceProjectMilestone::class, 'freelance_project_milestone_id');
    }

    /** @return BelongsTo<FreelancerProfile, $this> */
    public function freelancerProfile(): BelongsTo
    {
        return $this->belongsTo(FreelancerProfile::class);
    }

    /** @return MorphMany<MessageAttachment, $this> */
    public function attachments(): MorphMany
    {
        return $this->morphMany(MessageAttachment::class, 'messageable');
    }
}
