<?php

namespace App\Models;

use Database\Factories\JobSourceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'type', 'is_enabled', 'configuration'])]
class JobSource extends Model
{
    /** @use HasFactory<JobSourceFactory> */
    use HasFactory;

    public function listings(): HasMany
    {
        return $this->hasMany(JobSourceListing::class);
    }

    protected function casts(): array
    {
        return ['is_enabled' => 'boolean', 'configuration' => 'array'];
    }
}
