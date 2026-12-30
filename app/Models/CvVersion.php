<?php

namespace App\Models;

use Database\Factories\CvVersionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['cv_profile_id', 'original_filename', 'disk', 'file_path', 'mime_type', 'file_size', 'extracted_text', 'version'])]
class CvVersion extends Model
{
    /** @use HasFactory<CvVersionFactory> */
    use HasFactory;

    public function profile(): BelongsTo
    {
        return $this->belongsTo(CvProfile::class, 'cv_profile_id');
    }

    public function matches(): HasMany
    {
        return $this->hasMany(JobMatch::class);
    }
}
