<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\Mahasiswa\BuatJanjiController;
use App\Http\Controllers\Mahasiswa\JadwalDokterController;
use App\Http\Controllers\Mahasiswa\LiveAntrianController;
use App\Http\Controllers\Mahasiswa\NotifikasiController;
use App\Http\Controllers\Mahasiswa\PeminjamanController;
use App\Http\Controllers\Mahasiswa\RiwayatMedisController;
use App\Http\Controllers\Petugas\AlatController;
use App\Http\Controllers\Petugas\AntreanController;
use App\Http\Controllers\Petugas\DashboardController;
use App\Http\Controllers\Petugas\DokterController;
use App\Http\Controllers\Petugas\JadwalController;
use App\Http\Controllers\Petugas\PeminjamanController as PetugasPeminjamanController;
use App\Http\Controllers\Petugas\PengembalianController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

// ---- Publik / autentikasi ----
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')->name('logout');

Route::get('/', function () {
    $user = auth()->user();

    return $user instanceof User && $user->isPetugas()
        ? redirect()->route('petugas.dashboard')
        : redirect()->route('beranda');
});

// ---- Mahasiswa ----
Route::middleware(['auth', 'role:MAHASISWA'])->group(function () {
    Route::get('/beranda', [BerandaController::class, 'index'])->name('beranda');
    Route::get('/jadwal-dokter', [JadwalDokterController::class, 'index'])->name('jadwal-dokter');
    Route::get('/live-antrian', [LiveAntrianController::class, 'index'])->name('antrean.live');

    Route::get('/buat-janji', [BuatJanjiController::class, 'create'])->name('buat-janji');
    Route::post('/buat-janji', [BuatJanjiController::class, 'store'])->name('buat-janji.store');
    Route::get('/buat-janji/berhasil/{antrean}', [BuatJanjiController::class, 'berhasil'])->name('buat-janji.berhasil');

    Route::get('/peminjaman/formulir', [PeminjamanController::class, 'formulir'])->name('peminjaman.formulir');
    Route::post('/peminjaman', [PeminjamanController::class, 'store'])->name('peminjaman.store');
    Route::get('/peminjaman/saya', [PeminjamanController::class, 'saya'])->name('peminjaman.saya');
    Route::get('/peminjaman/{peminjaman}', [PeminjamanController::class, 'show'])->name('peminjaman.show');
    Route::post('/peminjaman/{peminjaman}/kembali', [PeminjamanController::class, 'ajukanKembali'])->name('peminjaman.kembali');

    Route::get('/riwayat-medis', [RiwayatMedisController::class, 'index'])->name('riwayat-medis');
    Route::get('/riwayat-medis/{rekamMedis}', [RiwayatMedisController::class, 'show'])->name('riwayat-medis.show');

    Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi');
    Route::post('/notifikasi/{notifikasi}/baca', [NotifikasiController::class, 'baca'])->name('notifikasi.baca');
    Route::post('/notifikasi/baca-semua', [NotifikasiController::class, 'bacaSemua'])->name('notifikasi.baca-semua');
});

// ---- Petugas ----
Route::middleware(['auth', 'role:PETUGAS'])->prefix('petugas')->name('petugas.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/antrean', [AntreanController::class, 'index'])->name('antrean');
    Route::post('/antrean/{antrean}/panggil', [AntreanController::class, 'panggil'])->name('antrean.panggil');
    Route::post('/antrean/{antrean}/lewati', [AntreanController::class, 'lewati'])->name('antrean.lewati');
    Route::post('/antrean/{antrean}/selesai', [AntreanController::class, 'selesai'])->name('antrean.selesai');
    Route::post('/antrean/{antrean}/konfirmasi', [AntreanController::class, 'konfirmasi'])->name('antrean.konfirmasi');
    Route::post('/antrean/{antrean}/rekam-medis', [AntreanController::class, 'rekamMedis'])->name('antrean.rekam-medis');

    Route::get('/peminjaman', [PetugasPeminjamanController::class, 'index'])->name('peminjaman');
    Route::post('/peminjaman/{peminjaman}/setujui', [PetugasPeminjamanController::class, 'setujui'])->name('peminjaman.setujui');
    Route::post('/peminjaman/{peminjaman}/tolak', [PetugasPeminjamanController::class, 'tolak'])->name('peminjaman.tolak');
    Route::post('/peminjaman/{peminjaman}/ambil', [PetugasPeminjamanController::class, 'ambil'])->name('peminjaman.ambil');

    Route::get('/pengembalian', [PengembalianController::class, 'index'])->name('pengembalian');
    Route::post('/pengembalian/{pengembalian}/verifikasi', [PengembalianController::class, 'verifikasi'])->name('pengembalian.verifikasi');

    Route::get('/alat', [AlatController::class, 'index'])->name('alat');
    Route::post('/alat', [AlatController::class, 'store'])->name('alat.store');
    Route::put('/alat/{alat}', [AlatController::class, 'update'])->name('alat.update');
    Route::post('/alat/{alat}/nonaktifkan', [AlatController::class, 'nonaktifkan'])->name('alat.nonaktifkan');

    Route::get('/dokter', [DokterController::class, 'index'])->name('dokter');
    Route::post('/dokter', [DokterController::class, 'store'])->name('dokter.store');
    Route::put('/dokter/{dokter}', [DokterController::class, 'update'])->name('dokter.update');
    Route::post('/dokter/{dokter}/nonaktifkan', [DokterController::class, 'nonaktifkan'])->name('dokter.nonaktifkan');

    Route::get('/jadwal', [JadwalController::class, 'index'])->name('jadwal');
    Route::post('/jadwal', [JadwalController::class, 'store'])->name('jadwal.store');
    Route::put('/jadwal/{jadwal}', [JadwalController::class, 'update'])->name('jadwal.update');
    Route::post('/jadwal/{jadwal}/nonaktifkan', [JadwalController::class, 'nonaktifkan'])->name('jadwal.nonaktifkan');
    Route::post('/layanan', [JadwalController::class, 'storeLayanan'])->name('layanan.store');
    Route::put('/layanan/{layanan}', [JadwalController::class, 'updateLayanan'])->name('layanan.update');
    Route::post('/layanan/{layanan}/nonaktifkan', [JadwalController::class, 'nonaktifkanLayanan'])->name('layanan.nonaktifkan');
});

// ponytail: temporary dev-only login for screenshot diffing; delete after.
if (app()->environment('local')) {
    Route::get('/_dev/login/{role}', function (string $role) {
        $user = \App\Models\User::where('nim_nip', $role === 'petugas' ? '198504122010011002' : '25082010048')->firstOrFail();
        auth()->login($user);
        request()->session()->regenerate();
        return redirect(request()->query('to', '/'));
    });
}
