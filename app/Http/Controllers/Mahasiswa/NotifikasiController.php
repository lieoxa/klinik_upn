<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Enums\TipeNotifikasi;
use App\Http\Controllers\Controller;
use App\Models\Notifikasi;
use Illuminate\Http\Request;

class NotifikasiController extends Controller
{
    public function index(Request $request)
    {
        $notifikasi = Notifikasi::where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->get();

        return view('pages.mahasiswa.notifikasi', [
            'notifikasi' => $notifikasi,
            'belumDibaca' => $notifikasi->where('dibaca', false)->count(),
            'ikon' => [
                TipeNotifikasi::ANTREAN_HAMPIR_GILIRAN->value => 'clock',
                TipeNotifikasi::ANTREAN_DIPANGGIL->value => 'bell-ring',
                TipeNotifikasi::ANTREAN_DIBATALKAN_OTOMATIS->value => 'ban',
                TipeNotifikasi::PEMINJAMAN_DISETUJUI->value => 'package-check',
                TipeNotifikasi::PEMINJAMAN_DITOLAK->value => 'ban',
                TipeNotifikasi::PENGEMBALIAN_SELESAI->value => 'check-circle',
                TipeNotifikasi::SISTEM->value => 'siren',
            ],
        ]);
    }

    public function baca(Request $request, Notifikasi $notifikasi)
    {
        abort_unless($notifikasi->user_id === $request->user()->id, 403);

        $notifikasi->update(['dibaca' => true]);

        return $notifikasi->tautan
            ? redirect($notifikasi->tautan)
            : back();
    }

    public function bacaSemua(Request $request)
    {
        Notifikasi::where('user_id', $request->user()->id)
            ->where('dibaca', false)
            ->update(['dibaca' => true]);

        return back()->with('status', 'Semua notifikasi ditandai terbaca.');
    }
}
