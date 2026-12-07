<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Tabel `user` berasal dari aplikasi lama dan belum punya kolom password.
 * Seeder ini memberi password awal agar Laravel bisa login.
 */
class UserPasswordSeeder extends Seeder
{
    public const DEFAULT_PASSWORD = 'klinik123';

    public function run(): void
    {
        DB::table('user')->update([
            'password' => Hash::make(self::DEFAULT_PASSWORD),
        ]);
    }
}