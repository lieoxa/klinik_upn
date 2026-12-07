<?php

namespace App\Http\Controllers\Petugas;

use App\Enums\StatusAntrean;
use App\Http\Controllers\Controller;
use App\Models\Antrean;
use App\Models\Layanan;
use App\Services\AntreanService;
use App\Services\RekamMedisService;
use Illuminate\Http\Request;

class AntreanController extends Controller
{
    public function __construct(
        private readonly AntreanService $antrean,
        private readonly RekamMedisService $rekamMedis,
    ) {}

    public function index(Request $request)
    {
        $this->antrean->batalOtomatis();

        $tanggal = $request->query('tanggal', today()->toDateString());
        $q = trim((string) $request->query('q'));
        $poliSlug = $request->query('poli');
        $statusSlug = $request->query('status');

        $layanan = Layanan::where('aktif', true)->orderBy('urutan')->get();
        $layananTerpilih = $poliSlug ? $layanan->firstWhere('kode_antrean', strtoupper($poliSlug)) : null;

        $statusMap = [
            'menunggu' => StatusAntrean::MENUNGGU,
            'dipanggil' => StatusAntrean::DIPANGGIL,
            'dilewati' => StatusAntrean::DILEWATI,
            'selesai' => StatusAntrean::SELESAI,
        ];
        $statusTerpilih = $statusSlug ? ($statusMap[$statusSlug] ?? null) : null;

        $semua = Antrean::with(['layanan', 'dokter', 'mahasiswa'])
            ->whereDate('tanggal', $tanggal)
            ->orderBy('urutan')
            ->get();

        $daftar = $semua
            ->when($layananTerpilih, fn ($c) => $c->where('layanan_id', $layananTerpilih->id))
            ->when($statusTerpilih, fn ($c) => $c->where('status', $statusTerpilih))
            ->when($q !== '', fn ($c) => $c->filter(fn (Antrean $a) => str_contains(
                mb_strtolower($a->nomor . ' ' . $a->mahasiswa->nama . ' ' . $a->mahasiswa->nim_nip . ' ' . $a->dokter->nama),
                mb_strtolower($q),
            )))
            ->values();

        return view('pages.petugas.antrean', [
            'today' => today()->locale('id')->translatedFormat('l, j F Y'),
            'tanggal' => $tanggal,
            'shift' => 'P-02',
            'stats' => [
                ['label' => 'Menunggu', 'value' => $semua->where('status', StatusAntrean::MENUNGGU)->count(), 'icon' => 'clock-amber', 'tone' => 'amber'],
                ['label' => 'Sedang dipanggil', 'value' => $semua->where('status', StatusAntrean::DIPANGGIL)->count(), 'icon' => 'bell-ring-green', 'tone' => 'green'],
                ['label' => 'Selesai hari ini', 'value' => $semua->where('status', StatusAntrean::SELESAI)->count(), 'icon' => 'check-circle-blue', 'tone' => 'blue'],
                ['label' => 'Dilewati / batal', 'value' => $semua->whereIn('status', [StatusAntrean::DILEWATI, StatusAntrean::DIBATALKAN])->count(), 'icon' => 'ban-red', 'tone' => 'red'],
            ],
            'poli' => $layanan->map(fn (Layanan $l) => [
                'label' => $l->nama,
                'slug' => strtolower($l->kode_antrean),
                'active' => $layananTerpilih?->id === $l->id,
            ])->prepend(['label' => 'Semua Poli', 'slug' => null, 'active' => ! $layananTerpilih])->values()->all(),
            'statuses' => [
                ['label' => 'Semua', 'slug' => null, 'active' => ! $statusTerpilih],
                ['label' => 'Menunggu (' . $semua->where('status', StatusAntrean::MENUNGGU)->count() . ')', 'slug' => 'menunggu', 'active' => $statusTerpilih === StatusAntrean::MENUNGGU],
                ['label' => 'Dipanggil (' . $semua->where('status', StatusAntrean::DIPANGGIL)->count() . ')', 'slug' => 'dipanggil', 'active' => $statusTerpilih === StatusAntrean::DIPANGGIL],
                ['label' => 'Dilewati (' . $semua->where('status', StatusAntrean::DILEWATI)->count() . ')', 'slug' => 'dilewati', 'active' => $statusTerpilih === StatusAntrean::DILEWATI],
                ['label' => 'Selesai (' . $semua->where('status', StatusAntrean::SELESAI)->count() . ')', 'slug' => 'selesai', 'active' => $statusTerpilih === StatusAntrean::SELESAI],
            ],
            'antrean' => $daftar,
            'total' => $semua->count(),
            'sedangDipanggil' => $semua->firstWhere('status', StatusAntrean::DIPANGGIL),
        ]);
    }

    public function panggil(Antrean $antrean)
    {
        $this->antrean->panggil($antrean);

        return back()->with('status', "Antrean {$antrean->nomor} dipanggil.");
    }

    public function konfirmasi(Antrean $antrean)
    {
        $this->antrean->konfirmasi($antrean);

        return back()->with('status', "Kehadiran {$antrean->nomor} dikonfirmasi.");
    }

    public function lewati(Antrean $antrean)
    {
        $this->antrean->lewati($antrean);

        return back()->with('status', "Antrean {$antrean->nomor} dilewati.");
    }

    public function selesai(Antrean $antrean)
    {
        $this->antrean->selesaikan($antrean);

        return back()->with('status', "Antrean {$antrean->nomor} selesai.");
    }

    public function rekamMedis(Request $request, Antrean $antrean)
    {
        $data = $request->validate([
            'tekanan_darah' => ['nullable', 'string', 'max:20'],
            'suhu' => ['nullable', 'numeric', 'between:30,45'],
            'nadi' => ['nullable', 'integer', 'between:20,250'],
            'berat_badan' => ['nullable', 'numeric', 'between:1,400'],
            'tinggi_badan' => ['nullable', 'numeric', 'between:30,250'],
            'keluhan' => ['nullable', 'string', 'max:1000'],
            'anamnesis' => ['nullable', 'string', 'max:2000'],
            'pemeriksaan_fisik' => ['nullable', 'string', 'max:2000'],
            'diagnosis' => ['required', 'string', 'min:3', 'max:2000'],
            'kode_icd' => ['nullable', 'string', 'max:20'],
            'tindakan' => ['nullable', 'string', 'max:2000'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'resep' => ['nullable', 'array'],
            'resep.*.nama_obat' => ['required_with:resep.*.jumlah', 'string', 'max:150'],
            'resep.*.dosis' => ['nullable', 'string', 'max:100'],
            'resep.*.jumlah' => ['nullable', 'string', 'max:50'],
            'resep.*.aturan_pakai' => ['nullable', 'string', 'max:100'],
        ]);

        $resep = collect($data['resep'] ?? [])
            ->filter(fn ($r) => ! empty($r['nama_obat']))
            ->values()
            ->all();

        $rekam = $this->rekamMedis->catat($antrean, $request->user(), $data, $resep);

        return redirect()->route('petugas.antrean', ['tanggal' => $antrean->tanggal->toDateString()])
            ->with('status', "Rekam medis {$rekam->kode} tersimpan.");
    }
}
