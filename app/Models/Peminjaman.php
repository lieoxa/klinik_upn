<?php

namespace App\Models;

use App\Enums\StatusPeminjaman;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Peminjaman extends BaseModel
{
    protected $table = 'peminjaman';

    protected $casts = [
        'status' => StatusPeminjaman::class,
        'tgl_mulai' => 'date',
        'tgl_kembali' => 'date',
        'jumlah' => 'integer',
        'diverifikasi_pada' => 'datetime',
        'diambil_pada' => 'datetime',
    ];

    public function peminjam(): BelongsTo
    {
        return $this->belongsTo(User::class, 'peminjam_id');
    }

    public function alat(): BelongsTo
    {
        return $this->belongsTo(Alat::class, 'alat_id');
    }

    public function diverifikasiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh_id');
    }

    public function pengembalian(): HasOne
    {
        return $this->hasOne(Pengembalian::class, 'peminjaman_id');
    }
}
