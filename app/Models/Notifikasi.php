<?php

namespace App\Models;

use App\Enums\TipeNotifikasi;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notifikasi extends BaseModel
{
    protected $table = 'notifikasi';

    // Tabel hanya punya created_at.
    const UPDATED_AT = null;

    protected $casts = [
        'tipe' => TipeNotifikasi::class,
        'dibaca' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
