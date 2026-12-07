<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class Layanan extends BaseModel
{
    protected $table = 'layanan';

    public $timestamps = false;

    protected $casts = [
        'urutan' => 'integer',
        'aktif' => 'boolean',
    ];

    public function dokter(): HasMany
    {
        return $this->hasMany(Dokter::class, 'layanan_id');
    }

    public function jadwal(): HasMany
    {
        return $this->hasMany(JadwalPraktik::class, 'layanan_id');
    }

    public function antrean(): HasMany
    {
        return $this->hasMany(Antrean::class, 'layanan_id');
    }
}
