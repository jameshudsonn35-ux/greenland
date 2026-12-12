<?php

namespace App\Models;

use App\Enums\FreelanceMilestoneStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FreelanceProjectMilestone extends Model
{
    protected $guarded = ['id', 'status'];

    protected function casts(): array
    {
        return [
            'status' => FreelanceMilestoneStatus::class,
            'sort_order' => 'integer',
            'due_at' => 'datetime',
            'submitted_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(FreelanceProject::class, 'freelance_project_id');
    }
}
