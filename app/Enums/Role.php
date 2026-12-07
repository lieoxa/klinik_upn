<?php

namespace App\Enums;

enum Role: string
{
    case MAHASISWA = 'MAHASISWA';
    case PETUGAS = 'PETUGAS';

    public function label(): string
    {
        return match ($this) {
            self::MAHASISWA => 'Mahasiswa',
            self::PETUGAS => 'Petugas',
        };
    }
}