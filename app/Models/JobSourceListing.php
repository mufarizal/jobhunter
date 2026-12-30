<?php

namespace App\Models;

use Database\Factories\JobSourceListingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['job_listing_id', 'job_source_id', 'external_id', 'source_url', 'application_method', 'retrieved_at', 'raw_metadata'])]
class JobSourceListing extends Model
{
    /** @use HasFactory<JobSourceListingFactory> */
    use HasFactory;

    public function jobListing(): BelongsTo
    {
        return $this->belongsTo(JobListing::class);
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(JobSource::class, 'job_source_id');
    }

    protected function casts(): array
    {
        return ['retrieved_at' => 'datetime', 'raw_metadata' => 'array'];
    }
}
