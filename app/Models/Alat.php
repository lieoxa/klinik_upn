<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Alat extends BaseModel
{
    protected $table = 'alat';

    public $timestamps = false;

    protected $casts = [
        'stok_total' => 'integer',
        'stok' => 'integer',
        'maks_hari' => 'integer',
        'aktif' => 'boolean',
    ];

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriAlat::class, 'kategori_id');
    }

    public function peminjaman(): HasMany
    {
        return $this->hasMany(Peminjaman::class, 'alat_id');
    }

    public function tersedia(): int
    {
        return max(0, $this->stok);
    }
}
