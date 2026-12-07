<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Enums\StatusAntrean;
use App\Http\Controllers\Controller;
use App\Models\Antrean;
use App\Models\Layanan;
use App\Models\Notifikasi;
use Illuminate\Http\Request;

class LiveAntrianController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $hariIni = today();

        $layanan = Layanan::where('aktif', true)->orderBy('urutan')->get();
        $poliSlug = $request->query('poli');
        $layananTerpilih = $poliSlug ? $layanan->firstWhere('kode_antrean', strtoupper($poliSlug)) : null;

        $semua = Antrean::with(['layanan', 'dokter', 'mahasiswa'])
            ->whereDate('tanggal', $hariIni)
            ->orderBy('urutan')
            ->get();

        $antreanSaya = $semua->firstWhere('mahasiswa_id', $user->id);
        $dipanggil = $semua->firstWhere('status', StatusAntrean::DIPANGGIL);

        // Antrean di depan saya: yang masih menunggu dengan urutan lebih kecil.
        $diDepan = $antreanSaya
            ? $semua->where('status', StatusAntrean::MENUNGGU)
                ->where('urutan', '<', $antreanSaya->urutan)
                ->count()
            : null;

        $daftar = $semua
            ->when($layananTerpilih, fn ($c) => $c->where('layanan_id', $layananTerpilih->id))
            ->values();

        return view('pages.mahasiswa.live-antrian', [
            'today' => $hariIni->locale('id')->translatedFormat('l, j F Y'),
            'dipanggil' => $dipanggil,
            'antreanSaya' => $antreanSaya,
            'diDepan' => $diDepan,
            'estimasiMenit' => $diDepan === null ? null : $diDepan * 10,
            'daftar' => $daftar,
            'totalMenunggu' => $semua->where('status', StatusAntrean::MENUNGGU)->count(),
            'poli' => $layanan->map(fn (Layanan $l) => [
                'label' => $l->nama,
                'slug' => strtolower($l->kode_antrean),
                'active' => $layananTerpilih?->id === $l->id,
            ])->prepend(['label' => 'Semua Poli', 'slug' => null, 'active' => ! $layananTerpilih])->values()->all(),
            'notifications' => Notifikasi::where('user_id', $user->id)->where('dibaca', false)->count(),
            'user' => [
                'name' => $user->nama,
                'role' => $user->isPetugas() ? 'Petugas Klinik' : 'Civitas UPN',
            ],
        ]);
    }
}
