<?php

namespace App\Http\Controllers;

use App\Enums\Hari;
use App\Enums\StatusAntrean;
use App\Models\Antrean;
use App\Models\JadwalPraktik;
use App\Models\Notifikasi;
use App\Support\Constants;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Beranda portal mahasiswa.
 *
 * Bentuk data mengikuti node Figma Beranda (hero, layanan, dokter bertugas,
 * info). Nilai yang tersedia di database diisi dari database; teks pemasaran
 * tetap statis karena itu isi desain, bukan data.
 */
class BerandaController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $hariIni = CarbonImmutable::today();

        $jadwalHariIni = JadwalPraktik::with(['dokter', 'layanan'])
            ->where('hari', Hari::dariCarbon($hariIni))
            ->where('aktif', true)
            ->orderBy('jam_mulai')
            ->get();

        $menunggu = Antrean::whereDate('tanggal', $hariIni->toDateString())->aktif()->count();

        return view('pages.mahasiswa.beranda', [
            'user' => [
                'name' => $user->nama,
                'role' => $user->isPetugas() ? 'Petugas Klinik' : 'Civitas UPN',
            ],
            'today' => $hariIni->locale('id')->translatedFormat('l, j F Y'),
            'queue' => [
                'status' => $this->statusLayanan($hariIni) ? 'Buka Sekarang' : 'Tutup Sekarang',
                'count' => $menunggu,
                'place' => 'Gedung Wahidin Lantai 1',
                'capacity' => 'Kapasitas Poli: ' . $jadwalHariIni->sum('kuota') . ' Layanan',
            ],
            'services' => $this->services($jadwalHariIni, $menunggu),
            'doctors' => $this->dokterBertugas($jadwalHariIni),
            'infos' => $this->infos(),
            'notifications' => Notifikasi::where('user_id', $user->id)->where('dibaca', false)->count(),
        ]);
    }

    private function statusLayanan(CarbonImmutable $hari): bool
    {
        if ($hari->isWeekend()) {
            return false;
        }

        $jam = $hari->format('H:i');

        return $jam >= Constants::JAM_MULAI && $jam <= Constants::JAM_SELESAI;
    }

    /**
     * @param  \Illuminate\Support\Collection<int, JadwalPraktik>  $jadwal
     * @return list<array<string, mixed>>
     */
    private function services($jadwal, int $menunggu): array
    {
        return [
            [
                'title' => 'Buat Janji', 'icon' => 'calendar-check', 'route' => 'buat-janji',
                'text' => 'Pemeriksaan umum dan poli gigi terjadwal. Hindari antrean panjang dengan memilih slot jam spesifik.',
                'tags' => [['label' => 'Reguler & Gigi', 'type' => 'default']],
                'meta_icon' => 'sparkle', 'meta' => $jadwal->pluck('layanan_id')->unique()->count() . ' poli tersedia', 'cta' => 'Daftar Sekali',
            ],
            [
                'title' => 'Live Antrian', 'icon' => 'radio', 'route' => 'antrean.live',
                'text' => 'Pantau kuota tersisa dan pergerakan nomor giliran secara real-time dari ruang kelas maupun asrama.',
                'tags' => [['label' => 'Real-Time', 'type' => 'live']],
                'meta_icon' => 'sparkle', 'meta' => $menunggu . ' pasien menunggu', 'cta' => 'Cek Layar',
            ],
            [
                'title' => 'Jadwal Dokter', 'icon' => 'calendar-days', 'route' => 'jadwal-dokter',
                'text' => 'Ketersediaan dokter jaga umum, dokter gigi, konselor psikologis, dan perawat bertugas kampus.',
                'tags' => [['label' => 'Minggu Ini', 'type' => 'default']],
                'meta_icon' => 'sparkle', 'meta' => \App\Models\Dokter::where('aktif', true)->count() . ' dokter jaga aktif', 'cta' => 'Lihat Kalender',
            ],
            [
                'title' => 'Riwayat Medis', 'icon' => 'clipboard', 'route' => 'riwayat-medis',
                'text' => 'Arsip rekam medis personal, ringkasan diagnosis konsultasi, catatan alergi, dan riwayat e-resep.',
                'tags' => [['label' => 'Tersimpan Aman', 'type' => 'default']],
                'meta_icon' => 'sparkle', 'meta' => $this->metaRiwayat(), 'cta' => 'Buka Rekam',
            ],
            [
                'title' => 'Konsultasi Online', 'icon' => 'message-square', 'route' => null,
                'text' => 'Telekomunikasi cepat via chat dan video daring untuk keluhan ringan, konsultasi gizi, dan skrining awal.',
                'tags' => [['label' => 'Segera Hadir', 'type' => 'warning'], ['label' => 'Tanya Dokter', 'type' => 'default']],
                'meta_icon' => 'clock-muted', 'meta' => 'Respons ~5 mnt', 'cta' => 'Belum tersedia',
            ],
            [
                'title' => 'Peminjaman Alat', 'icon' => 'box', 'route' => 'peminjaman.formulir',
                'text' => 'Pengajuan pinjam kursi roda, kruk, tabung oksigen portabel, dan kotak P3K darurat kegiatan UKM.',
                'tags' => [['label' => 'Gratis Sivitas', 'type' => 'default']],
                'meta_icon' => 'sparkle', 'meta' => $this->metaAlat(), 'cta' => 'Pinjam Alat',
            ],
        ];
    }

    private function metaRiwayat(): string
    {
        $terakhir = \App\Models\RekamMedis::where('mahasiswa_id', auth()->id())
            ->orderByDesc('created_at')->value('created_at');

        return $terakhir
            ? 'Terakhir: ' . CarbonImmutable::parse($terakhir)->locale('id')->translatedFormat('j M Y')
            : 'Belum ada rekam';
    }

    private function metaAlat(): string
    {
        $alat = \App\Models\Alat::where('aktif', true)->orderByDesc('stok')->limit(2)->get();

        if ($alat->isEmpty()) {
            return 'Belum ada alat';
        }

        return 'Tersedia: ' . $alat->map(fn ($a) => $a->stok . ' ' . \Illuminate\Support\Str::before($a->nama, ' '))->implode(', ');
    }

    /**
     * @param  \Illuminate\Support\Collection<int, JadwalPraktik>  $jadwal
     * @return list<array<string, string>>
     */
    private function dokterBertugas($jadwal): array
    {
        return $jadwal->map(function (JadwalPraktik $j) {
            $nama = $j->dokter->namaLengkap();
            $inisial = collect(explode(' ', \Illuminate\Support\Str::of($nama)->replace(['dr.', 'Ns.', 'Apt.', ','], '')->squish()->value()))
                ->filter()->take(2)->map(fn ($k) => \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($k, 0, 1)))->implode('');

            return [
                'initials' => $inisial ?: 'DR',
                'name' => $nama,
                'place' => $j->layanan->nama . ' • ' . $j->ruang,
                'hours' => 'Praktik ' . $j->jam_mulai . ' – ' . $j->jam_selesai . ' WIB',
            ];
        })->values()->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function infos(): array
    {
        return [
            [
                'icon' => 'pill', 'title' => 'Klaim Obat Gratis dengan KTM',
                'lines' => ['Mahasiswa aktif berhak memperoleh resep obat esensial tanpa biaya tambahan. Cukup tunjukkan KTM fisik atau kartu digital di SIAKAD UPN pada loket farmasi.'],
            ],
            [
                'icon' => 'clock-circle', 'title' => 'Jam Operasional Pelayanan',
                'lines' => [
                    'Senin - Jumat: ' . Constants::JAM_MULAI . ' - ' . Constants::JAM_SELESAI . ' WIB',
                    'Istirahat Layanan: ' . Constants::ISTIRAHAT_MULAI . ' - ' . Constants::ISTIRAHAT_SELESAI . ' WIB',
                ],
            ],
        ];
    }
}
