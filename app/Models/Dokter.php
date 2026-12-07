<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Dokter extends BaseModel
{
    protected $table = 'dokter';

    protected $casts = [
        'rating' => 'float',
        'pengalaman_tahun' => 'integer',
        'aktif' => 'boolean',
    ];

    public function layanan(): BelongsTo
    {
        return $this->belongsTo(Layanan::class, 'layanan_id');
    }

    public function jadwal(): HasMany
    {
        return $this->hasMany(JadwalPraktik::class, 'dokter_id');
    }

    public function antrean(): HasMany
    {
        return $this->hasMany(Antrean::class, 'dokter_id');
    }

    public function namaLengkap(): string
    {
        return trim($this->nama . ($this->gelar ? ', ' . $this->gelar : ''));
    }
}
