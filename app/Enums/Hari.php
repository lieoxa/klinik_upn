<?php

namespace App\Enums;

enum Hari: string
{
    case SENIN = 'SENIN';
    case SELASA = 'SELASA';
    case RABU = 'RABU';
    case KAMIS = 'KAMIS';
    case JUMAT = 'JUMAT';
    case SABTU = 'SABTU';
    case MINGGU = 'MINGGU';

    public function label(): string
    {
        return ucfirst(strtolower($this->value));
    }

    /** Nomor ISO 1..7, dipakai untuk filter jadwal mingguan. */
    public function iso(): int
    {
        return array_search($this, self::cases(), true) + 1;
    }

    public static function dariCarbon(\Carbon\CarbonInterface $tanggal): self
    {
        return self::cases()[$tanggal->isoWeekday() - 1];
    }
}