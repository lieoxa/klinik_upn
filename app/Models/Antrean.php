<?php

namespace App\Models;

use App\Enums\StatusAntrean;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Antrean extends BaseModel
{
    protected $table = 'antrean';

    protected $casts = [
        'status' => StatusAntrean::class,
        'tanggal' => 'date',
        'urutan' => 'integer',
        'waktu_dipanggil' => 'datetime',
        'batas_konfirmasi' => 'datetime',
        'hadir_dikonfirmasi' => 'boolean',
    ];

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mahasiswa_id');
    }

    public function dokter(): BelongsTo
    {
        return $this->belongsTo(Dokter::class, 'dokter_id');
    }

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(JadwalPraktik::class, 'jadwal_id');
    }

    public function layanan(): BelongsTo
    {
        return $this->belongsTo(Layanan::class, 'layanan_id');
    }

    public function rekamMedis(): HasOne
    {
        return $this->hasOne(RekamMedis::class, 'antrean_id');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->whereIn('status', [StatusAntrean::MENUNGGU->value, StatusAntrean::DIPANGGIL->value]);
    }
}
