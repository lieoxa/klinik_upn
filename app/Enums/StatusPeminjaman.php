<?php

namespace App\Enums;

enum StatusPeminjaman: string
{
    case DIAJUKAN = 'DIAJUKAN';
    case DISETUJUI = 'DISETUJUI';
    case DITOLAK = 'DITOLAK';
    case DIPINJAM = 'DIPINJAM';
    case PENGEMBALIAN_DIAJUKAN = 'PENGEMBALIAN_DIAJUKAN';
    case DIKEMBALIKAN = 'DIKEMBALIKAN';

    public function label(): string
    {
        return match ($this) {
            self::DIAJUKAN => 'Diajukan',
            self::DISETUJUI => 'Disetujui',
            self::DITOLAK => 'Ditolak',
            self::DIPINJAM => 'Dipinjam',
            self::PENGEMBALIAN_DIAJUKAN => 'Pengembalian diajukan',
            self::DIKEMBALIKAN => 'Dikembalikan',
        };
    }
}