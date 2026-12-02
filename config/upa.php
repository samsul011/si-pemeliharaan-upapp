<?php

/*
|--------------------------------------------------------------------------
| Pengaturan khusus UPA Perawatan dan Perbaikan
|--------------------------------------------------------------------------
| Nilai dengan env(...) dapat diubah lewat file .env tanpa menyentuh kode.
| Setelah mengubah .env, cukup muat ulang halaman (tidak perlu restart).
*/

return [
    /*
    | Penjadwalan slot perbaikan pada Antrean Perbaikan.
    | Vendor bekerja pagi sampai siang.
    */
    'jam_kerja_mulai' => env('UPA_JAM_KERJA_MULAI', '08:00'),
    'jam_kerja_selesai' => env('UPA_JAM_KERJA_SELESAI', '12:00'),

    // Lama satu pekerjaan perbaikan, dalam menit.
    'durasi_slot_menit' => (int) env('UPA_DURASI_SLOT_MENIT', 120),

    // Jarak antar-kandidat jam mulai yang dicoba, dalam menit (08.00, 08.30, 09.00, ...).
    'langkah_slot_menit' => (int) env('UPA_LANGKAH_SLOT_MENIT', 30),

    // Hari kerja vendor: 1 = Senin ... 7 = Minggu.
    'hari_kerja' => array_map('intval', explode(',', env('UPA_HARI_KERJA', '1,2,3,4,5'))),

    // Batas pencarian slot ke depan, dalam hari.
    'batas_cari_hari' => (int) env('UPA_BATAS_CARI_HARI', 30),

    // Kode formulir baku UPA (dicetak pada formulir).
    'kode_formulir' => [
        'laporan_kerusakan' => 'FM-Polnes-11-02-03/R3',
        'kartu_perbaikan' => 'FM-Polnes-11-02-03/R3',
        'kartu_perawatan' => 'FM-Polnes-11-02-01/R3',
    ],

    // Keterangan pada kepala formulir cetak (PDF), disalin dari formulir baku UPA.
    'formulir' => [
        'tanggal_revisi' => '24 Januari 2024',
        'tanggal_berlaku' => '24 Januari 2024',
    ],

    // Kop surat UPA pada laporan foto dokumentasi (bagian bawah kartu hasil perawatan).
    'kop' => [
        'instansi' => [
            'KEMENTERIAN PENDIDIKAN TINGGI, SAINS, DAN TEKNOLOGI',
            'POLITEKNIK NEGERI SAMARINDA',
            'UNIT PENUNJANG AKADEMIK PERAWATAN DAN PERBAIKAN',
        ],
        'alamat' => [
            'Jalan Dr. Ciptomangunkusumo Kampus Gunung Panjang Samarinda 75131',
            'Telepon (0541) 260588 – 260553 - 262018. Fax (0541) 260355',
            'Laman www.polnes.ac.id Surel polnes@polnes.ac.id - humas@polnes.ac.id',
        ],
    ],

    // Kota pada tanda tangan rekap cetak, mis. "Samarinda, 4 November 2026".
    'kota' => env('UPA_KOTA', 'Samarinda'),

    // Nama Ka. UPA.PP di bawah tanda tangan rekap cetak (ditandatangani di kertas; UPA hanya memakai akun Admin UPA).
    'ka_upa' => env('UPA_NAMA_KA_UPA', 'Ir. Suwarto, ST., MT., IPM'),

    // Kata sandi awal akun yang dibuat saat instalasi (database/seeders/AkunAwalSeeder.php).
    'kata_sandi_awal' => env('UPA_KATA_SANDI_AWAL', 'upapolnes2026'),
];
