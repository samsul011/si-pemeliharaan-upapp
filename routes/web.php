<?php

use App\Http\Controllers\AkunController;
use App\Http\Controllers\AntreanController;
use App\Http\Controllers\ArsipKartuController;
use App\Http\Controllers\AsetController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\CetakController;
use App\Http\Controllers\GedungJurusanController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\Master\GedungController;
use App\Http\Controllers\Master\PenggunaController;
use App\Http\Controllers\Master\VendorController;
use App\Http\Controllers\PekerjaanController;
use App\Http\Controllers\PerawatanController;
use App\Http\Controllers\PerawatanVendorController;
use App\Http\Controllers\PersetujuanController;
use App\Http\Controllers\RekapController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [LoginController::class, 'create'])->name('login');
    Route::post('/masuk', [LoginController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::get('/', BerandaController::class)->name('beranda');
    Route::post('/keluar', [LoginController::class, 'destroy'])->name('logout');

    // Akun sendiri: lihat data akun dan ganti kata sandi. Akun jurusan/unit dipakai bersama satu jurusan,
    // jadi tidak memiliki menu ini; kata sandinya diatur Admin UPA lewat Data › Pengguna.
    Route::middleware('peran:wadir,admin_upa,vendor')->group(function () {
        Route::get('/akun', [AkunController::class, 'edit'])->name('akun.edit');
        Route::put('/akun/data', [AkunController::class, 'ubahData'])->name('akun.data');
        Route::put('/akun/kata-sandi', [AkunController::class, 'kataSandi'])->name('akun.kata-sandi');
    });

    // Akun jurusan/unit: gedung miliknya beserta progres perbaikan setiap unit
    Route::get('/gedung-jurusan', [GedungJurusanController::class, 'index'])->middleware('peran:pelapor')->name('gedung-jurusan');

    // Laporan Kerusakan
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
    Route::middleware('peran:pelapor,wadir')->group(function () {
        Route::get('/laporan/buat', [LaporanController::class, 'create'])->name('laporan.create');
        Route::post('/laporan', [LaporanController::class, 'store'])->name('laporan.store');
    });
    Route::get('/laporan/{laporan}', [LaporanController::class, 'show'])->name('laporan.show');
    Route::get('/laporan/{laporan}/foto', [LaporanController::class, 'foto'])->name('laporan.foto');
    Route::get('/laporan/{laporan}/kartu/foto/{foto}', [LaporanController::class, 'fotoKartu'])->name('perbaikan.foto');

    // Pengesahan Wakil Direktur
    Route::middleware('peran:wadir')->group(function () {
        Route::get('/persetujuan', [PersetujuanController::class, 'index'])->name('persetujuan.index');
        Route::post('/laporan/{laporan}/setujui', [PersetujuanController::class, 'store'])->name('laporan.setujui');
    });

    // Antrean perbaikan dan penugasan vendor (Admin UPA)
    Route::middleware('peran:admin_upa')->group(function () {
        Route::get('/antrean', [AntreanController::class, 'index'])->name('antrean.index');
        Route::post('/laporan/{laporan}/tugaskan', [AntreanController::class, 'tugaskan'])->name('laporan.tugaskan');
    });

    // Pekerjaan vendor: mengisi kartu hasil perbaikan
    Route::middleware('peran:vendor')->group(function () {
        Route::get('/pekerjaan', [PekerjaanController::class, 'index'])->name('pekerjaan.index');
        Route::get('/laporan/{laporan}/kartu', [PekerjaanController::class, 'edit'])->name('kartu.edit');
        Route::post('/laporan/{laporan}/kartu', [PekerjaanController::class, 'store'])->name('kartu.store');
    });

    // Perawatan AC: jadwal, pembagian vendor, realisasi, dan usulan beban (petugas UPA)
    Route::middleware('peran:admin_upa')->group(function () {
        Route::get('/perawatan', [PerawatanController::class, 'index'])->name('perawatan.index');
        Route::get('/perawatan/usulan', [PerawatanController::class, 'usulan'])->name('perawatan.usulan');
    });
    Route::middleware('peran:admin_upa')->group(function () {
        Route::post('/perawatan/{jadwal}/pembagian', [PerawatanController::class, 'pembagian'])->name('perawatan.pembagian');
        Route::post('/perawatan/{jadwal}/bagi-otomatis', [PerawatanController::class, 'bagiOtomatis'])->name('perawatan.bagi-otomatis');
        Route::post('/perawatan/usulan', [PerawatanController::class, 'simpanUsulan'])->name('perawatan.usulan.simpan');
    });
    Route::get('/perawatan/kartu/{kartu}', [PerawatanController::class, 'kartu'])->name('perawatan.kartu');
    Route::get('/perawatan/kartu/{kartu}/foto/{foto}', [PerawatanController::class, 'foto'])->name('perawatan.foto');

    // Perawatan AC untuk vendor
    Route::middleware('peran:vendor')->group(function () {
        Route::get('/perawatan-vendor', [PerawatanVendorController::class, 'index'])->name('perawatan.vendor');
        Route::get('/perawatan-vendor/unit/{aset}', [PerawatanVendorController::class, 'edit'])->name('perawatan.vendor.kartu');
        Route::post('/perawatan-vendor/unit/{aset}', [PerawatanVendorController::class, 'store'])->name('perawatan.vendor.simpan');
    });

    // Data aset: dapat dilihat petugas UPA, diubah oleh admin UPA
    Route::middleware('peran:admin_upa')->group(function () {
        Route::get('/aset/tambah', [AsetController::class, 'create'])->name('aset.create');
        Route::post('/aset', [AsetController::class, 'store'])->name('aset.store');
        Route::get('/aset/{aset}/ubah', [AsetController::class, 'edit'])->name('aset.edit');
        Route::put('/aset/{aset}', [AsetController::class, 'update'])->name('aset.update');
    });
    Route::middleware('peran:admin_upa')->group(function () {
        Route::get('/aset', [AsetController::class, 'index'])->name('aset.index');
        Route::get('/aset/{aset}', [AsetController::class, 'show'])->name('aset.show');
    });

    // Rekap kegiatan dan biaya (Wakil Direktur dan Admin UPA)
    Route::middleware('peran:wadir,admin_upa')->group(function () {
        Route::get('/rekap', [RekapController::class, 'index'])->name('rekap.index');
        Route::get('/rekap/pdf', [RekapController::class, 'pdf'])->name('rekap.pdf');
        Route::get('/rekap/excel', [RekapController::class, 'excel'])->name('rekap.excel');
    });

    // Arsip kartu hasil (Wadir, Admin UPA, dan vendor: vendor hanya melihat dan mencetak kartunya sendiri)
    Route::middleware('peran:wadir,admin_upa,vendor')->group(function () {
        // Arsip kartu hasil yang sudah selesai: saring tahun, bulan, gedung, lalu kelas; cetak ulang yang dipilih.
        Route::get('/rekap/kartu/{jenis}', [ArsipKartuController::class, 'index'])
            ->whereIn('jenis', ['perawatan', 'perbaikan'])->name('rekap.kartu');
        Route::get('/rekap/kartu/perawatan/cetak', [CetakController::class, 'arsipPerawatan'])->name('rekap.kartu.cetak-perawatan');
        Route::get('/rekap/kartu/perbaikan/cetak', [CetakController::class, 'arsipPerbaikan'])->name('rekap.kartu.cetak-perbaikan');
    });

    // Cetak formulir baku (PDF). Hak lihat per laporan/kartu diperiksa di CetakController
    // (vendor hanya untuk pekerjaan dan kartunya sendiri).
    Route::middleware('peran:pelapor,wadir,admin_upa,vendor')->group(function () {
        Route::get('/laporan/{laporan}/cetak', [CetakController::class, 'laporan'])->name('cetak.laporan');
        Route::get('/perawatan/kartu/{kartu}/cetak', [CetakController::class, 'kartuPerawatan'])->name('cetak.kartu-perawatan');
    });
    Route::middleware('peran:admin_upa')->group(function () {
        // Kartu perawatan dicetak per kelas (ruang) atau per unit AC yang dipilih, bukan satu gedung sekaligus.
        Route::get('/perawatan/{jadwal}/gedung/{gedung}/pilih-cetak', [CetakController::class, 'pilihPerawatan'])->name('perawatan.pilih-cetak');
        Route::get('/perawatan/{jadwal}/gedung/{gedung}/cetak', [CetakController::class, 'perawatanGedung'])->name('cetak.perawatan-gedung');
    });

    // Data master (admin UPA)
    Route::middleware('peran:admin_upa')->prefix('master')->name('master.')->group(function () {
        Route::redirect('/', '/aset')->name('index');
        Route::resource('gedung', GedungController::class)->except(['show', 'destroy'])
            ->parameters(['gedung' => 'gedung']);
        Route::resource('vendor', VendorController::class)->except(['show', 'destroy']);
        Route::resource('pengguna', PenggunaController::class)->except(['show', 'destroy'])
            ->parameters(['pengguna' => 'pengguna']);
    });
});
