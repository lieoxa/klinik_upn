<?php

namespace App\Models;

use App\Enums\KondisiPengembalian;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pengembalian extends BaseModel
{
    protected $table = 'pengembalian';

    public $timestamps = false;

    protected $casts = [
        'kondisi' => KondisiPengembalian::class,
        'diajukan_pada' => 'datetime',
        'diverifikasi_pada' => 'datetime',
        'tanggal_kembali' => 'date',
        'lengkap' => 'boolean',
        'nominal_denda' => 'integer',
    ];

    public function peminjaman(): BelongsTo
    {
        return $this->belongsTo(Peminjaman::class, 'peminjaman_id');
    }

    public function diverifikasiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh_id');
    }
}
