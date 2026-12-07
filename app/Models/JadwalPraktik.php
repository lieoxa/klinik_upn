<?php

namespace App\Models;

use App\Enums\Hari;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JadwalPraktik extends BaseModel
{
    protected $table = 'jadwal_praktik';

    public $timestamps = false;

    protected $casts = [
        'hari' => Hari::class,
        'kuota' => 'integer',
        'aktif' => 'boolean',
    ];

    public function dokter(): BelongsTo
    {
        return $this->belongsTo(Dokter::class, 'dokter_id');
    }

    public function layanan(): BelongsTo
    {
        return $this->belongsTo(Layanan::class, 'layanan_id');
    }

    public function antrean(): HasMany
    {
        return $this->hasMany(Antrean::class, 'jadwal_id');
    }
}
