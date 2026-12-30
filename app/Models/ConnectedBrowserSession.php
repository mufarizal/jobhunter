<?php

namespace App\Models;

use Database\Factories\ConnectedBrowserSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'portal', 'status', 'expires_at', 'last_used_at', 'storage_path'])]
class ConnectedBrowserSession extends Model
{
    /** @use HasFactory<ConnectedBrowserSessionFactory> */
    use HasFactory;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'last_used_at' => 'datetime',
        ];
    }
}
