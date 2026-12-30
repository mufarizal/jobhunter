<?php

namespace App\Models;

use Database\Factories\JobMatchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['job_listing_id', 'cv_version_id', 'score', 'explanation', 'skill_gaps', 'model', 'analyzed_at'])]
class JobMatch extends Model
{
    /** @use HasFactory<JobMatchFactory> */
    use HasFactory;

    public function jobListing(): BelongsTo
    {
        return $this->belongsTo(JobListing::class);
    }

    public function cvVersion(): BelongsTo
    {
        return $this->belongsTo(CvVersion::class);
    }

    protected function casts(): array
    {
        return ['score' => 'integer', 'skill_gaps' => 'array', 'analyzed_at' => 'datetime'];
    }
}
