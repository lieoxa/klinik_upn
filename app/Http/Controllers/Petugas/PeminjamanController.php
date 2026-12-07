<?php

namespace App\Http\Controllers\Petugas;

use App\Enums\StatusPeminjaman;
use App\Http\Controllers\Controller;
use App\Models\Peminjaman;
use App\Services\PeminjamanService;
use Illuminate\Http\Request;

class PeminjamanController extends Controller
{
    public function __construct(private readonly PeminjamanService $service) {}

    public function index(Request $request)
    {
        $status = $request->query('status');

        $daftar = Peminjaman::with(['alat', 'peminjam', 'diverifikasiOleh'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByDesc('created_at')
            ->get();

        $ringkasan = [
            'diajukan' => Peminjaman::where('status', StatusPeminjaman::DIAJUKAN)->count(),
            'disetujui' => Peminjaman::where('status', StatusPeminjaman::DISETUJUI)->count(),
            'dipinjam' => Peminjaman::where('status', StatusPeminjaman::DIPINJAM)->count(),
            'terlambat' => Peminjaman::where('status', StatusPeminjaman::DIPINJAM)
                ->whereDate('tgl_kembali', '<', today())->count(),
        ];

        return view('pages.petugas.peminjaman', [
            'daftar' => $daftar,
            'status' => $status,
            'ringkasan' => $ringkasan,
            'tab' => [
                ['label' => 'Semua', 'slug' => null, 'count' => Peminjaman::count()],
                ['label' => 'Diajukan', 'slug' => 'DIAJUKAN', 'count' => $ringkasan['diajukan']],
                ['label' => 'Disetujui', 'slug' => 'DISETUJUI', 'count' => $ringkasan['disetujui']],
                ['label' => 'Dipinjam', 'slug' => 'DIPINJAM', 'count' => $ringkasan['dipinjam']],
                ['label' => 'Pengembalian', 'slug' => 'PENGEMBALIAN_DIAJUKAN', 'count' => Peminjaman::where('status', StatusPeminjaman::PENGEMBALIAN_DIAJUKAN)->count()],
                ['label' => 'Dikembalikan', 'slug' => 'DIKEMBALIKAN', 'count' => Peminjaman::where('status', StatusPeminjaman::DIKEMBALIKAN)->count()],
                ['label' => 'Ditolak', 'slug' => 'DITOLAK', 'count' => Peminjaman::where('status', StatusPeminjaman::DITOLAK)->count()],
            ],
        ]);
    }

    public function setujui(Request $request, Peminjaman $peminjaman)
    {
        $this->service->setujui($peminjaman, $request->user());

        return back()->with('status', 'Peminjaman disetujui, stok dipotong.');
    }

    public function tolak(Request $request, Peminjaman $peminjaman)
    {
        $data = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $this->service->tolak($peminjaman, $request->user(), $data['alasan_penolakan']);

        return back()->with('status', 'Peminjaman ditolak.');
    }

    public function ambil(Peminjaman $peminjaman)
    {
        $this->service->ambil($peminjaman);

        return back()->with('status', 'Alat diserahkan, status menjadi Dipinjam.');
    }
}
