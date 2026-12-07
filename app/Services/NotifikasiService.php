<?php

namespace App\Services;

use App\Enums\TipeNotifikasi;
use App\Models\Notifikasi;
use App\Models\User;

class NotifikasiService
{
    public function kirim(
        User $user,
        TipeNotifikasi $tipe,
        string $judul,
        string $isi,
        ?string $refTipe = null,
        ?string $refId = null,
        ?string $tautan = null,
    ): Notifikasi {
        return Notifikasi::create([
            'user_id' => $user->id,
            'tipe' => $tipe,
            'judul' => $judul,
            'isi' => $isi,
            'dibaca' => false,
            'ref_tipe' => $refTipe,
            'ref_id' => $refId,
            'tautan' => $tautan,
        ]);
    }
}
