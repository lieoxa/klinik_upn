<?php

namespace App\Enums;

enum StatusAntrean: string
{
    case MENUNGGU = 'MENUNGGU';
    case DIPANGGIL = 'DIPANGGIL';
    case DILEWATI = 'DILEWATI';
    case SELESAI = 'SELESAI';
    case DIBATALKAN = 'DIBATALKAN';

    public function label(): string
    {
        return match ($this) {
            self::MENUNGGU => 'Menunggu',
            self::DIPANGGIL => 'Dipanggil',
            self::DILEWATI => 'Dilewati',
            self::SELESAI => 'Selesai',
            self::DIBATALKAN => 'Dibatalkan',
        };
    }

    public function aktif(): bool
    {
        return in_array($this, [self::MENUNGGU, self::DIPANGGIL], true);
    }
}