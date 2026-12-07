<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RekamMedis extends BaseModel
{
    protected $table = 'rekam_medis';

    protected $casts = [
        'suhu' => 'float',
        'nadi' => 'integer',
        'berat_badan' => 'float',
        'tinggi_badan' => 'float',
        'imt' => 'float',
        'obat_diambil_pada' => 'datetime',
    ];

    public function antrean(): BelongsTo
    {
        return $this->belongsTo(Antrean::class, 'antrean_id');
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mahasiswa_id');
    }

    public function dokter(): BelongsTo
    {
        return $this->belongsTo(Dokter::class, 'dokter_id');
    }

    public function dicatatOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh_id');
    }

    public function resepItem(): HasMany
    {
        return $this->hasMany(ResepItem::class, 'rekam_medis_id')->orderBy('urutan');
    }
}
