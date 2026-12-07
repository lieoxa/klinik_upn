<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Enums\StatusPeminjaman;
use App\Http\Controllers\Controller;
use App\Models\Alat;
use App\Models\KategoriAlat;
use App\Models\Peminjaman;
use App\Services\PeminjamanService;
use Illuminate\Http\Request;

class PeminjamanController extends Controller
{
    public function __construct(private readonly PeminjamanService $service) {}

    public function formulir(Request $request)
    {
        $alat = Alat::with('kategori')
            ->where('aktif', true)
            ->where('stok', '>', 0)
            ->orderBy('nama')
            ->get();

        $kategori = KategoriAlat::whereIn('id', $alat->pluck('kategori_id')->unique())
            ->orderBy('nama')
            ->get();

        $pilih = $request->query('alat');

        return view('pages.mahasiswa.peminjaman-formulir', [
            'alat' => $alat,
            'kategori' => $kategori,
            'pilih' => $pilih,
            'aktifSaya' => Peminjaman::with('alat')
                ->where('peminjam_id', $request->user()->id)
                ->whereIn('status', ['DIAJUKAN', 'DISETUJUI', 'DIPINJAM', 'PENGEMBALIAN_DIAJUKAN'])
                ->orderByDesc('created_at')
                ->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'alat_id' => ['required', 'string', 'exists:alat,id'],
            'tgl_mulai' => ['required', 'date'],
            'tgl_kembali' => ['required', 'date'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'keperluan' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $alat = Alat::findOrFail($data['alat_id']);

        $peminjaman = $this->service->ajukan(
            $request->user(), $alat, $data['tgl_mulai'], $data['tgl_kembali'], (int) $data['jumlah'], $data['keperluan']
        );

        return redirect()->route('peminjaman.show', $peminjaman)
            ->with('status', 'Pengajuan peminjaman berhasil dikirim.');
    }

    public function saya(Request $request)
    {
        $peminjaman = Peminjaman::with('alat')
            ->where('peminjam_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->get();

        // Status di-cast ke enum, jadi perbandingan memakai objek enum.
        return view('pages.mahasiswa.peminjaman-saya', [
            'peminjaman' => $peminjaman,
            'hitung' => [
                'aktif' => $peminjaman->filter(fn ($p) => in_array($p->status, [StatusPeminjaman::DISETUJUI, StatusPeminjaman::DIPINJAM], true))->count(),
                'menunggu' => $peminjaman->filter(fn ($p) => in_array($p->status, [StatusPeminjaman::DIAJUKAN, StatusPeminjaman::PENGEMBALIAN_DIAJUKAN], true))->count(),
                'selesai' => $peminjaman->filter(fn ($p) => $p->status === StatusPeminjaman::DIKEMBALIKAN)->count(),
            ],
        ]);
    }

    public function show(Request $request, Peminjaman $peminjaman)
    {
        abort_unless($peminjaman->peminjam_id === $request->user()->id, 403);

        $peminjaman->load(['alat.kategori', 'pengembalian', 'diverifikasiOleh']);

        return view('pages.mahasiswa.peminjaman-show', compact('peminjaman'));
    }

    public function ajukanKembali(Request $request, Peminjaman $peminjaman)
    {
        abort_unless($peminjaman->peminjam_id === $request->user()->id, 403);

        $data = $request->validate([
            'catatan_mahasiswa' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->service->ajukanKembali($peminjaman, $data['catatan_mahasiswa'] ?? null);

        return redirect()->route('peminjaman.show', $peminjaman)
            ->with('status', 'Pengembalian diajukan. Menunggu verifikasi petugas.');
    }
}
