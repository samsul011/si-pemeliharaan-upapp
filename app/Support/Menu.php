<?php

namespace App\Support;

use App\Enums\Peran;

/**
 * Daftar menu untuk setiap peran.
 * 'aktif' (opsional): pola nama route yang membuat menu tersorot, mis. ['aset.*', 'master.*'].
 */
class Menu
{
    public static function untuk(Peran $peran): array
    {
        $beranda = ['label' => 'Beranda', 'ikon' => 'home', 'route' => 'beranda'];
        // Menu "Data": tab AC (semua petugas UPA) serta Gedung, Vendor, Pengguna (Admin UPA).
        $data = ['label' => 'Data', 'ikon' => 'box', 'route' => 'aset.index', 'aktif' => ['aset.*', 'master.*']];

        $menu = match ($peran) {
            Peran::Pelapor => [
                ['label' => 'Buat Laporan', 'ikon' => 'plus', 'route' => 'laporan.create'],
                ['label' => 'Laporan Saya', 'ikon' => 'list', 'route' => 'laporan.index'],
                ['label' => 'Gedung', 'ikon' => 'gedung', 'route' => 'gedung-jurusan'],
            ],
            Peran::Wadir => [
                ['label' => 'Persetujuan', 'ikon' => 'check', 'route' => 'persetujuan.index'],
                ['label' => 'Buat Laporan', 'ikon' => 'plus', 'route' => 'laporan.create'],
                ['label' => 'Semua Laporan', 'ikon' => 'list', 'route' => 'laporan.index'],
                ['label' => 'Rekap', 'ikon' => 'chart', 'route' => 'rekap.index'],
            ],
            Peran::AdminUpa => [
                ['label' => 'Antrean Perbaikan', 'ikon' => 'list', 'route' => 'antrean.index'],
                ['label' => 'Semua Laporan', 'ikon' => 'list', 'route' => 'laporan.index'],
                ['label' => 'Perawatan AC', 'ikon' => 'calendar', 'route' => 'perawatan.index'],
                $data,
                ['label' => 'Rekap', 'ikon' => 'chart', 'route' => 'rekap.index'],
            ],
            Peran::Vendor => [
                ['label' => 'Pekerjaan Perbaikan', 'ikon' => 'list', 'route' => 'pekerjaan.index'],
                ['label' => 'Perawatan AC', 'ikon' => 'calendar', 'route' => 'perawatan.vendor'],
                ['label' => 'Kartu Perawatan AC', 'ikon' => 'list', 'route' => 'rekap.kartu', 'params' => ['jenis' => 'perawatan']],
                ['label' => 'Kartu Perbaikan', 'ikon' => 'list', 'route' => 'rekap.kartu', 'params' => ['jenis' => 'perbaikan']],
            ],
        };

        return [$beranda, ...$menu];
    }
}
