<?php

namespace App\Services;

use App\Enums\Hari;
use App\Enums\StatusAntrean;
use App\Enums\TipeNotifikasi;
use App\Models\Antrean;
use App\Models\HariLibur;
use App\Models\JadwalPraktik;
use App\Models\User;
use App\Support\Constants;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AntreanService
{
    public function __construct(private readonly NotifikasiService $notifikasi) {}

    /**
     * Buat antrean baru untuk jadwal tertentu.
     */
    public function buat(User $mahasiswa, JadwalPraktik $jadwal, string $keluhan, ?CarbonImmutable $tanggal = null): Antrean
    {
        $jadwal->loadMissing('layanan');
        $tanggal = ($tanggal ?? $this->tanggalBerikutnya($jadwal))->startOfDay();

        return DB::transaction(function () use ($mahasiswa, $jadwal, $keluhan, $tanggal) {
            $duplikat = Antrean::where('mahasiswa_id', $mahasiswa->id)
                ->where('jadwal_id', $jadwal->id)
                ->whereDate('tanggal', $tanggal->toDateString())
                ->aktif()
                ->exists();

            if ($duplikat) {
                throw ValidationException::withMessages([
                    'jadwal' => 'Anda sudah memiliki antrean aktif pada jadwal ini.',
                ]);
            }

            $terpakai = Antrean::where('layanan_id', $jadwal->layanan_id)
                ->whereDate('tanggal', $tanggal->toDateString())
                ->lockForUpdate()
                ->count();

            if ($terpakai >= $jadwal->kuota) {
                throw ValidationException::withMessages([
                    'jadwal' => 'Kuota layanan pada tanggal ini sudah penuh.',
                ]);
            }

            $urutan = $terpakai + 1;
            [$slotMulai, $slotSelesai] = $this->slot($jadwal, $urutan);

            $antrean = Antrean::create([
                'mahasiswa_id' => $mahasiswa->id,
                'dokter_id' => $jadwal->dokter_id,
                'jadwal_id' => $jadwal->id,
                'layanan_id' => $jadwal->layanan_id,
                'tanggal' => $tanggal->toDateString(),
                'urutan' => $urutan,
                'nomor' => $this->nomor($jadwal->layanan->kode_antrean, $urutan),
                'slot_mulai' => $slotMulai,
                'slot_selesai' => $slotSelesai,
                'keluhan' => $keluhan,
                'status' => StatusAntrean::MENUNGGU,
            ]);

            $this->notifikasi->kirim(
                $mahasiswa,
                TipeNotifikasi::SISTEM,
                'Antrean dibuat',
                "Antrean {$antrean->nomor} untuk {$jadwal->layanan->nama} pada {$tanggal->translatedFormat('d M Y')}.",
                'ANTREAN',
                $antrean->id,
                route('beranda'),
            );

            return $antrean;
        });
    }

    public function panggil(Antrean $antrean): Antrean
    {
        $this->pastikanAktif($antrean);

        $antrean->update([
            'status' => StatusAntrean::DIPANGGIL,
            'waktu_dipanggil' => now(),
            'batas_konfirmasi' => now()->addMinutes(Constants::BATAS_KONFIRMASI_MENIT),
        ]);

        $this->notifikasi->kirim(
            $antrean->mahasiswa,
            TipeNotifikasi::ANTREAN_DIPANGGIL,
            'Antrean dipanggil',
            "Nomor {$antrean->nomor}, silakan menuju ruang pemeriksaan.",
            'ANTREAN',
            $antrean->id,
            route('beranda'),
        );

        return $antrean;
    }

    public function konfirmasi(Antrean $antrean): Antrean
    {
        $antrean->update(['hadir_dikonfirmasi' => true]);

        return $antrean;
    }

    public function lewati(Antrean $antrean, ?string $alasan = null): Antrean
    {
        $antrean->update([
            'status' => StatusAntrean::DILEWATI,
            'hadir_dikonfirmasi' => false,
        ]);

        $this->notifikasi->kirim(
            $antrean->mahasiswa,
            TipeNotifikasi::SISTEM,
            'Antrean dilewati',
            $alasan ?: "Antrean {$antrean->nomor} dilewati karena tidak hadir saat dipanggil.",
            'ANTREAN',
            $antrean->id,
            route('beranda'),
        );

        return $antrean;
    }

    public function selesaikan(Antrean $antrean): Antrean
    {
        $antrean->update(['status' => StatusAntrean::SELESAI]);

        return $antrean;
    }

    /**
     * Batalkan antrean DIPANGGIL yang melewati batas konfirmasi.
     */
    public function batalOtomatis(): int
    {
        $kadaluarsa = Antrean::aktif()
            ->where('status', StatusAntrean::DIPANGGIL)
            ->whereNotNull('batas_konfirmasi')
            ->where('batas_konfirmasi', '<', now())
            ->with('mahasiswa')
            ->get();

        foreach ($kadaluarsa as $antrean) {
            $antrean->update(['status' => StatusAntrean::DIBATALKAN]);

            $this->notifikasi->kirim(
                $antrean->mahasiswa,
                TipeNotifikasi::ANTREAN_DIBATALKAN_OTOMATIS,
                'Antrean dibatalkan',
                "Antrean {$antrean->nomor} dibatalkan otomatis karena tidak dikonfirmasi tepat waktu.",
                'ANTREAN',
                $antrean->id,
                route('beranda'),
            );
        }

        return $kadaluarsa->count();
    }

    /**
     * Tanggal terdekat (mulai hari ini) yang cocok dengan hari praktik dan bukan hari libur.
     */
    public function tanggalBerikutnya(JadwalPraktik $jadwal, int $maksHariKeDepan = 21): CarbonImmutable
    {
        $libur = HariLibur::query()->pluck('tanggal')
            ->map(fn ($t) => CarbonImmutable::parse((string) $t)->toDateString())
            ->all();
        $mulai = CarbonImmutable::today();

        for ($i = 0; $i <= $maksHariKeDepan; $i++) {
            $kandidat = $mulai->addDays($i);
            if (Hari::dariCarbon($kandidat) === $jadwal->hari && ! in_array($kandidat->toDateString(), $libur, true)) {
                return $kandidat;
            }
        }

        return $mulai;
    }

    private function nomor(string $kode, int $urutan): string
    {
        return $kode . '-' . str_pad((string) $urutan, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Slot waktu ke-`urutan` (1-based) dalam jam praktik, melewati jam istirahat.
     *
     * @return array{0: string, 1: string}
     */
    private function slot(JadwalPraktik $jadwal, int $urutan): array
    {
        $slots = $this->daftarSlot($jadwal->jam_mulai, $jadwal->jam_selesai);
        $index = max(0, $urutan - 1);
        $mulai = $slots[$index] ?? end($slots);
        $selesai = $slots[$index + 1] ?? $this->tambahMenit($mulai, Constants::SLOT_MENIT);

        return [$mulai, $selesai];
    }

    /** @return list<string> */
    private function daftarSlot(string $mulai, string $selesai): array
    {
        $slots = [];
        $kursor = $mulai;
        while ($kursor < $selesai) {
            $dalamIstirahat = $kursor >= Constants::ISTIRAHAT_MULAI && $kursor < Constants::ISTIRAHAT_SELESAI;
            if (! $dalamIstirahat) {
                $slots[] = $kursor;
            }
            $kursor = $this->tambahMenit($kursor, Constants::SLOT_MENIT);
        }

        return $slots ?: [$mulai];
    }

    private function tambahMenit(string $jam, int $menit): string
    {
        [$h, $m] = array_map('intval', explode(':', $jam));
        $total = $h * 60 + $m + $menit;

        return sprintf('%02d:%02d', intdiv($total, 60) % 24, $total % 60);
    }

    private function pastikanAktif(Antrean $antrean): void
    {
        if (! $antrean->status->aktif()) {
            throw ValidationException::withMessages([
                'antrean' => 'Antrean ini sudah tidak aktif.',
            ]);
        }
    }
}
