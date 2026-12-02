# SI Pemeliharaan UPA.PP

Sistem Informasi Pelaporan dan Pemeliharaan AC serta Peralatan Laboratorium, Bengkel, dan
Peralatan Penunjang Berbasis Web pada UPA Perawatan dan Perbaikan, Politeknik Negeri Samarinda.

Dibuat dengan Laravel 13 (PHP) dan Tailwind CSS. Basis data bawaan SQLite (satu berkas,
tanpa XAMPP); dapat juga memakai MySQL/MariaDB.

Isi panduan:

**A. Pemasangan dan pemakaian**
1. Kebutuhan
2. Pemasangan pertama kali
3. Akun awal
4. Langkah awal Admin UPA
5. Menjalankan aplikasi
6. Membuka dari ponsel
7. Pengaturan
8. Cadangan data
9. Memperbarui ke versi baru
10. Memakai MySQL
11. Memasang di server
12. Mengatasi masalah

**B. Panduan kode** (untuk pengelola yang ingin mengubah aplikasi)

---

# A. Pemasangan dan pemakaian

## 1. Kebutuhan
- **PHP 8.3 atau lebih baru** dan **Composer**. Cara termudah di Windows: buka PowerShell
  sebagai Administrator, lalu jalankan perintah dari https://php.new (tab Windows):

  ```powershell
  Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
  ```

  Tutup lalu buka lagi terminal setelahnya.
- Ekstensi PHP `pdo_sqlite` (atau `pdo_mysql`), `mbstring`, `dom`, `gd`, `zip`, `xmlreader`,
  `xmlwriter`, dan `fileinfo`. PHP dari php.new sudah memuat semuanya.
- Node.js **tidak** diperlukan; tampilan (CSS/JS) sudah disusun di folder `public/build`.

## 2. Pemasangan pertama kali
1. Unduh kode dari GitHub (tombol **Code › Download ZIP**, atau `git clone`), lalu ekstrak,
   misalnya ke `C:\upa-pp`.
2. Buka terminal **di dalam folder itu** (folder yang berisi file `artisan`), lalu jalankan:

   ```powershell
   composer run setup
   php artisan serve
   ```

   `composer run setup` (perlu internet) mengunduh pustaka ke folder `vendor`, membuat
   berkas pengaturan `.env`, membuat basis data `database\database.sqlite`, lalu mengisi
   data awal: 49 gedung, 560 ruang, 802 unit AC beserta kelompok rotasi perawatannya
   (dari DATA AC POLNES TAHUN 2026 dan JADWAL PERAWATAN TAHUN 2026), serta akun awal.
3. Buka `http://localhost:8000` di browser.

## 3. Akun awal
Kata sandi awal semua akun: **`upapolnes2026`** (diatur di `.env`, baris `UPA_KATA_SANDI_AWAL`,
sebelum `composer run setup` dijalankan).

| Peran | Nama pengguna |
|---|---|
| Admin UPA | `admin.upa` |
| Admin UPA (jabatan Teknisi UPA.PP) | `emil.yanto` |
| Admin UPA (jabatan Ka. UPA.PP) | `suwarto` |

Ketiga akun pihak UPA.PP berperan Admin UPA dan memakai menu yang sama; yang berbeda hanya
jabatannya. Tidak ada tahap paraf. Alur kerja: jurusan melapor, Wakil Direktur menyetujui, Teknisi
(Admin UPA) menugaskan vendor, lalu vendor mengisi kartu dan mengirim foto; hasilnya langsung masuk Rekap.
Nama Ka. UPA.PP pada cetakan Rekap diatur lewat `.env` (`UPA_NAMA_KA_UPA`).

Setelah masuk pertama kali, setiap pengguna **wajib mengganti kata sandi** lewat menu
**Akun saya** (kiri bawah). Bila pengguna lupa kata sandi, Admin UPA dapat mengisikan kata
sandi baru di **Data › Pengguna › Ubah**.

Akun jurusan/unit (peran Pelapor) dipakai bersama oleh satu jurusan, sehingga tidak memiliki
menu **Akun saya**; kata sandinya hanya diatur Admin UPA di **Data › Pengguna › Ubah**.
Akun jurusan memiliki menu **Gedung** untuk memantau progres perbaikan di gedung miliknya.
Menu **Rekap** (ringkasan biaya serta arsip kartu perawatan dan perbaikan) terbuka untuk
Wakil Direktur dan Admin UPA; Wakil Direktur hanya melihat dan mencetak.

## 4. Langkah awal Admin UPA
Masuk sebagai `admin.upa`, lalu lengkapi data berikut sebelum aplikasi dipakai:

1. **Data › Vendor**: tambahkan vendor beserta jenis layanannya (perawatan, perbaikan, atau
   keduanya), tanggal kontrak mulai–selesai, serta nama pengguna dan kata sandi akunnya.
   Centang "Khusus gedung laboratorium/bengkel" untuk vendor perawatan AC yang menangani
   gedung lab.
2. **Data › Pengguna**: buat akun untuk
   - Wakil Direktur (peran Wakil Direktur),
   - satu akun untuk setiap jurusan/unit yang melapor (peran Pelapor, ketik nama
     jurusan/unitnya; jurusan yang belum ada otomatis ditambahkan),
   - teknisi tambahan vendor bila perlu (dari **Data › Vendor › Ubah › Tambah akun untuk
     vendor ini**).
3. **Data › Gedung**: isi kolom "Jurusan / unit pemilik" untuk setiap gedung. Kolom ini
   menentukan gedung yang tampil di menu **Gedung** akun jurusan itu.
   Kelompok rotasi perawatan juga dapat diubah di sini.

### Pergantian vendor setiap bulan
Akun vendor hanya dapat dipakai selama masa kontrak vendornya.
- **Vendor baru**: tambahkan di **Data › Vendor** dengan tanggal kontraknya dan akunnya.
- **Vendor lama**: setelah tanggal kontrak selesai lewat, semua akunnya otomatis tidak dapat
  masuk, teknisi yang sedang masuk langsung dikeluarkan, dan vendor tidak muncul lagi di
  pilihan penugasan perbaikan maupun pembagian perawatan. Riwayat, kartu, dan rekap
  pekerjaannya tetap tersimpan.
- **Kontrak diperpanjang** atau vendor dipakai lagi: ubah tanggal kontrak selesai. Akun
  lamanya langsung dapat dipakai kembali. Perpanjang juga beberapa hari bila masih ada kartu
  yang perlu direvisi vendor setelah kontraknya habis.
- Hapus centang **Vendor aktif** untuk memutus kontrak sebelum tanggalnya.

### Kartu hasil perawatan AC
1. **Vendor** membuka **Perawatan AC**, memilih gedung dan unit, lalu menekan **Kamera** (memotret
   langsung) atau **Galeri** (memilih foto yang sudah ada). Foto **Cleaning Indoor** dan **Cleaning Outdoor** masing-masing
   wajib 1 foto; foto kartu riwayat boleh ditambahkan. Setiap foto diberi cap kegiatan, kode AC,
   tanggal, dan jam. Foto yang salah dihapus dengan tombol
   **Hapus foto**, lalu diambil ulang.
   Vendor juga mengisi **uraian pekerjaan** dan **material/biaya**, lalu menekan **Kirim kartu**.
2. Setelah dikirim, kartu langsung **Selesai** dan datanya masuk **Rekap**; kartu tidak dapat diubah
   lagi. Tidak ada tahap paraf; kolom pemeriksa pada formulir cetak ditandatangani langsung di kertas.
3. Pihak UPA mencetak per kelas atau per unit: **Perawatan AC › Pilih kelas / AC** pada baris
   gedung, pilih kelas, centang unit AC yang dicetak, lalu **Cetak yang dipilih (PDF)**.
   Vendor memeriksa dan mencetak kartunya sendiri lewat menu **Kartu Perawatan AC**.

### Kartu hasil perbaikan
1. **Vendor** membuka **Pekerjaan Perbaikan**, memilih pekerjaan, lalu menekan **Isi kartu hasil**.
   Foto **Sebelum Perbaikan** dan **Sesudah Perbaikan** masing-masing wajib minimal 1 (maksimal 5),
   diambil lewat **Kamera** atau dipilih dari **Galeri**, lalu diberi cap waktu. Nama kegiatan di
   bawah foto boleh diisi, mis. "Bongkar AC" dan "Pasang AC". Vendor mengisi pula uraian pekerjaan,
   tanggal pengerjaan, material, dan biaya, lalu menekan **Kirim kartu**.
2. Setelah dikirim, laporan langsung **Selesai** dan masuk **Rekap**; kartu tidak dapat diubah lagi.
   Tidak ada tahap paraf.
3. **Cetak formulir (PDF)** pada detail laporan berisi formulir di halaman 1 dan lembar foto
   "Kegiatan Perbaikan AC" di halaman 2. Vendor dapat mencetaknya untuk pekerjaannya sendiri.

### Menu vendor: cek dan cetak kartu
Vendor memiliki dua menu, **Kartu Perawatan AC** dan **Kartu Perbaikan**. Isinya hanya kartu
selesai milik vendor itu sendiri; saring tahun, bulan, gedung, dan kelas, lalu cetak ulang lewat
tautan **Cetak** atau centang beberapa kartu (paling banyak 30 sekali cetak).

### Mencetak ulang kartu bulan atau tahun lalu
Masuk sebagai Admin UPA atau Wakil Direktur, buka **Rekap › Kartu Perawatan AC** atau
**Rekap › Kartu Perbaikan**. Semua kartu yang sudah selesai tampil. Saring tahun dan bulan bila
perlu, pilih **Gedung** dari daftar (gulir; angka di belakang nama = jumlah kartu selesai),
lalu pilih **Kelas / ruang**, centang kartunya, dan tekan **Cetak yang dipilih (PDF)** (paling
banyak 30 kartu sekali cetak). Tautan **Cetak** di setiap baris mencetak satu kartu.

## 5. Menjalankan aplikasi
Setiap kali komputer dinyalakan ulang, buka terminal di folder `upa-pp` lalu jalankan:

```powershell
php artisan serve
```

dan buka `http://localhost:8000`. Biarkan terminal tetap terbuka selama aplikasi dipakai.

## 6. Membuka dari ponsel
**Satu jaringan Wi-Fi dengan komputer**
1. Jalankan `php artisan serve --host=0.0.0.0 --port=8000`
2. Cari alamat IP komputer dengan perintah `ipconfig` (bagian IPv4 Address, mis. 192.168.1.5).
3. Di ponsel buka `http://192.168.1.5:8000`. Bila tidak bisa dibuka, izinkan PHP pada
   Windows Defender Firewall.

**Dari jaringan lain (sementara, untuk uji coba)**
1. Pasang sekali: `winget install --id Cloudflare.cloudflared`
2. Terminal 1: `php artisan serve`; terminal 2: `cloudflared tunnel --url http://localhost:8000`
3. Buka alamat `https://....trycloudflare.com` yang muncul di terminal 2.

Alamat ini berubah setiap kali cloudflared dijalankan ulang dan hanya aktif selama komputer
menyala. Untuk pemakaian tetap, pasang aplikasi di server (bagian 11).

## 7. Pengaturan
Pengaturan diubah di berkas `.env` (buka dengan Notepad/VS Code). Setelah mengubah, muat
ulang halaman; bila memakai `php artisan config:cache`, jalankan perintah itu sekali lagi.

| Baris | Kegunaan |
|---|---|
| `APP_URL` | Alamat aplikasi, mis. `https://upapp.polnes.ac.id` |
| `UPA_JAM_KERJA_MULAI`, `UPA_JAM_KERJA_SELESAI` | Jam kerja vendor untuk usulan jadwal perbaikan |
| `UPA_DURASI_SLOT_MENIT` | Lama satu pekerjaan perbaikan (menit) |
| `UPA_HARI_KERJA` | Hari kerja vendor, 1 = Senin … 7 = Minggu |
| `UPA_KOTA` | Kota pada tanda tangan rekap cetak |
| `UPA_KATA_SANDI_AWAL` | Kata sandi awal akun saat pemasangan |

Kode formulir, tanggal revisi formulir, dan kop surat ada di `config/upa.php`.

## 8. Cadangan data
Salin dua hal berikut secara berkala (mis. setiap minggu) ke tempat lain:
- `database\database.sqlite` (seluruh data; bila memakai MySQL, ekspor basis data `upa_pp`
  lewat phpMyAdmin),
- folder `storage\app\private` (foto kerusakan dan foto dokumentasi perawatan/perbaikan).

Untuk memulihkan, salin kembali keduanya ke tempat semula.

## 9. Memperbarui ke versi baru
1. Hentikan server (Ctrl+C di terminal) dan buat cadangan data (bagian 8).
2. Ekstrak versi baru ke folder **baru**.
3. Salin dari folder lama ke folder baru: berkas `.env`, `database\database.sqlite`, dan
   folder `storage\app\private`.
4. Di folder baru jalankan:

   ```powershell
   composer install
   php artisan migrate --force
   php artisan serve
   ```

`php artisan migrate:fresh --seed --force` **menghapus semua data** dan mengisi ulang data
awal. Pakai hanya bila memang ingin memulai dari kosong.

## 10. Memakai MySQL
1. Buat basis data `upa_pp` (collation `utf8mb4_unicode_ci`), mis. lewat phpMyAdmin.
2. Di `.env`, ubah `DB_CONNECTION=sqlite` menjadi `DB_CONNECTION=mysql`, hapus tanda `#` pada
   baris `DB_HOST` sampai `DB_PASSWORD`, lalu sesuaikan isinya.
3. Jalankan `php artisan config:clear` lalu `php artisan migrate --seed --force`.

## 11. Memasang di server
Untuk server kampus (Apache/Nginx dengan PHP 8.3+):
1. Unggah folder `upa-pp`, lalu di folder itu jalankan:

   ```bash
   composer install --no-dev --optimize-autoloader
   cp .env.example .env
   php artisan key:generate
   ```

2. Sesuaikan `.env` (`APP_URL`, basis data), lalu:

   ```bash
   php artisan migrate --seed --force
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

3. Arahkan *document root* situs ke folder `public` (bukan folder `upa-pp`).
4. Pastikan folder `storage` dan `bootstrap/cache` dapat ditulis oleh server web.
5. Pakai HTTPS bila aplikasi dibuka dari luar jaringan kampus.

## 12. Mengatasi masalah

**`Could not open input file: artisan`** — terminal belum berada di folder `upa-pp`.
Pindah dulu dengan `cd C:\upa-pp` (sesuaikan lokasinya), periksa dengan `dir` bahwa ada
file `artisan`.

**`composer install` meminta ekstensi PHP** (mis. `requires ext-zip`) — buka `php.ini`
(lokasinya terlihat dengan `php --ini`), hapus tanda `;` di depan baris `extension=zip`
(atau ekstensi yang diminta), simpan, lalu ulangi.

**Foto gagal diunggah** — foto dari ponsel otomatis diperkecil sebelum dikirim. Bila tetap
gagal, buka `php.ini`, ubah `upload_max_filesize = 10M` dan `post_max_size = 40M`, simpan,
lalu jalankan ulang `php artisan serve`.

**Halaman "Terjadi kesalahan"** — untuk melihat penyebabnya, buka
`storage\logs\laravel.log` (baris paling bawah), atau sementara ubah `APP_DEBUG=true` di
`.env`. Kembalikan ke `false` setelah selesai.

**Halaman "Sesi berakhir"** — halaman terlalu lama dibiarkan terbuka. Muat ulang halaman
lalu ulangi.

---

# B. Panduan kode

### 1. Alur sebuah halaman

```
Browser ──► routes/web.php ──► Controller ──► Service (aturan bisnis) ──► Model (tabel)
                                   │
                                   └──► View (resources/views/*.blade.php) ──► Browser
```

Contoh: halaman **Antrean Perbaikan**
1. `routes/web.php` → baris `Route::get('/antrean', ...)`
2. `app/Http/Controllers/AntreanController.php` → fungsi `index()`
3. `app/Services/AntreanService.php` → menyusun urutan dan slot
4. `resources/views/antrean/index.blade.php` → tampilan

### 2. Peta folder

| Folder / file | Isi |
|---|---|
| `routes/web.php` | Daftar alamat halaman dan siapa yang boleh membuka (`peran:...`) |
| `app/Http/Controllers/` | Menerima isian formulir, memeriksa (validasi), memanggil Service, membuka View |
| `app/Services/` | **Aturan bisnis**: alur laporan, antrean, perbaikan, perawatan AC, rekap |
| `app/Models/` | Satu file per tabel basis data beserta relasinya |
| `app/Enums/` | Pilihan tetap: peran, status laporan, kategori aset, tingkat kerusakan, dll. |
| `app/Support/Menu.php` | Menu samping untuk setiap peran |
| `app/Support/Cetak.php` | Pembuat PDF (dompdf) untuk semua cetakan |
| `app/Support/RekapExcel.php` | Penyusun file Excel rekap |
| `config/upa.php` | Pengaturan UPA: jam kerja vendor, kode formulir, kop surat, kata sandi awal |
| `database/migrations/` | Struktur semua tabel dalam satu file (urut sesuai ketergantungan) |
| `database/seeders/` | Data awal: kelompok rotasi, gedung/ruang/AC, jurusan/unit dan akun awal |
| `database/data/data-ac-2026.json` | Data AC POLNES 2026 yang sudah diseragamkan |
| `resources/views/` | Tampilan halaman (Blade) |
| `resources/views/components/` | Potongan tampilan yang dipakai ulang (lencana status, ikon, dll.) |
| `resources/views/cetak/` | Tampilan PDF: formulir baku dan rekap |
| `resources/views/errors/` | Halaman galat (403, 404, 419, 500, dll.) |
| `resources/css/app.css` | Warna dan gaya (tombol, kartu, isian, tabel) |
| `resources/js/app.js` | Skrip kecil: tambah baris material, total biaya, pengecilan foto |
| `lang/id/` | Pesan kesalahan berbahasa Indonesia |
| `tests/` | Uji otomatis (`tests/Feature`) dan data uji (`tests/Seeders/DataUjiSeeder.php`) |

### 3. Perubahan yang sering dilakukan

#### Menambah akun atau jurusan awal saat pemasangan
`database/seeders/AkunAwalSeeder.php` → isi daftar `UNIT`, `VENDOR`, dan `AKUN`.
Setelah aplikasi berjalan, akun dan jurusan cukup ditambah lewat menu **Data**.

#### Mengubah aturan urutan antrean
`app/Services/AntreanService.php`
- fungsi `urutkan()` → urutan antrean sesuai waktu laporan masuk
- fungsi `cariSlot()` → aturan slot paling awal dalam jam kerja vendor, tidak bentrok dengan
  pekerjaan lain di ruang yang sama

#### Mengubah aturan perawatan AC
`app/Services/PerawatanService.php`
- `periode()` → periode bulanan dan kelompok rotasinya
- `bagiOtomatis()` → cara membagi gedung ke vendor (gedung lab ke vendor khusus lab)
- `kirimFoto()` → vendor mengirim foto Cleaning Indoor/Outdoor (kartu menunggu isian UPA)
- `isiKartu()` → Admin UPA mengisi uraian, material, dan biaya lalu kartu langsung Selesai
- Halaman isian Admin UPA → `app/Http/Controllers/IsianKartuPerawatanController.php`

Alur perbaikan sejenis ada di `app/Services/PerbaikanService.php` (`kirimFoto()` oleh vendor,
`isiKartu()` oleh Admin UPA). Halaman foto vendor → `PekerjaanController.php`; halaman isian
Admin UPA → `IsianKartuPerbaikanController.php`, daftar isiannya di Antrean (tab
`?tab=isian`, `resources/views/antrean/_isian.blade.php`).

Kelompok rotasi tiap gedung diubah di **Data › Gedung**. Usulan pembagian kelompok yang
lebih seimbang diisi di **Perawatan AC › Usulan beban jadwal**.

#### Mengubah formulir cetak (PDF)
Formulir mengikuti FORMAT FORM PERBAIKAN dan FORMAT FORM PERAWATAN dari UPA.
- Kode dokumen, tanggal revisi, tanggal berlaku, kop → `config/upa.php`
- Gaya umum (ukuran huruf, garis, margin) → `resources/views/cetak/_gaya.blade.php`
- Kepala formulir (logo, judul, kotak nomor) → `resources/views/cetak/_kepala.blade.php`
- Kartu hasil perbaikan/perawatan → `resources/views/cetak/_kartu.blade.php`
- Laporan Kerusakan + Kartu Hasil Perbaikan → `resources/views/cetak/laporan.blade.php`;
  lembar foto perbaikan (halaman 2) → `_foto-perbaikan.blade.php`
- Kop surat lembar foto → `resources/views/cetak/_kop.blade.php`
- Halaman pilih kelas/AC sebelum cetak kartu perawatan → `resources/views/perawatan/pilih-cetak.blade.php`
  (`CetakController::pilihPerawatan`)
- Kartu Hasil Perawatan + foto dokumentasi → `resources/views/cetak/kartu-perawatan.blade.php`,
  `_foto-dokumentasi.blade.php`, `_foto-lampiran.blade.php`
- Rekap → `resources/views/cetak/rekap.blade.php`
- Arsip kartu di menu Rekap → `app/Http/Controllers/ArsipKartuController.php` dan
  `resources/views/rekap/arsip.blade.php`; cetak beberapa laporan perbaikan sekaligus →
  `resources/views/cetak/laporan-kumpulan.blade.php` (isi per laporan di `_laporan-isi.blade.php`);
  batas sekali cetak → `MAKS_CETAK_ARSIP` di `CetakController.php`
- Logo → ganti file `resources/cetak/logo-polnes.png`

PDF dibuat dengan dompdf yang tidak mendukung flexbox/grid, jadi tata letak formulir
memakai tabel dengan ukuran mm.

#### Mengubah foto dokumentasi
- Jenis foto dan batas jumlah (`CLEANING`, `MAKS_CLEANING`, `PERBAIKAN`, `MAKS_PERBAIKAN`)
  → `app/Models/FotoKegiatan.php`
- Aturan unggah → `app/Http/Controllers/PerawatanVendorController.php` dan
  `PekerjaanController.php` (`store`)
- Tampilan kamera satu kelompok foto → `resources/views/perawatan/_kamera.blade.php`
- Tombol Kamera/Galeri dan cap waktu (`gambarCap`) → `resources/js/app.js`; setelah diubah jalankan `npm run build`
- Ukuran foto yang disimpan (1600 px) dan versi cetak (900 px) → `app/Support/Gambar.php`
- Foto disimpan di `storage/app/private` dan hanya dapat dibuka lewat aplikasi oleh
  pengguna yang berhak.

#### Mengubah cara hitung rekap
`app/Services/RekapService.php` (aturan hitung tertulis di komentar atas file). Kolom
Excel di `app/Support/RekapExcel.php`. Riwayat per unit (**Data › AC › detail**) disusun di
`app/Models/Aset.php`, fungsi `riwayat()`.

#### Menambah atau mengubah menu
`app/Support/Menu.php`. Isi `'route'` dengan nama route dari `routes/web.php`.

#### Mengubah halaman Gedung akun jurusan
- Laporan yang dihitung milik jurusan → `scopeMilikJurusan()` di `app/Models/LaporanKerusakan.php`
  (juga menentukan laporan yang boleh dibuka akun jurusan, `bolehDilihatOleh()`)
- Halaman → `app/Http/Controllers/GedungJurusanController.php` dan
  `resources/views/gedung-jurusan/index.blade.php`

#### Mengubah tulisan status, peran, atau kategori
`app/Enums/` → fungsi `label()` di setiap file.

#### Mengubah warna atau latar
- Warna → `resources/css/app.css` bagian `@theme` (mis. `--color-hijau`), lalu jalankan
  `npm install` (sekali) dan `npm run build` (perlu Node.js).
- Foto halaman masuk → timpa `public/images/latar-login.jpg` (lebar ≥ 1600 piksel).
- Motif hijau → `public/images/motif-kanan-atas.svg` dan `motif-kiri-bawah.svg`.

#### Menambah kolom baru pada sebuah tabel
1. Buat migrasi: `php artisan make:migration tambah_kolom_x_ke_aset --table=aset`
2. Isi migrasinya, lalu jalankan `php artisan migrate`
3. Tambahkan nama kolom ke `$fillable` di file Model
4. Tambahkan aturan validasi di Controller dan isian di View

### 4. Uji otomatis dan data uji

| Perintah | Kegunaan |
|---|---|
| `php artisan test` | Menjalankan uji otomatis; pastikan semuanya lolos setelah mengubah kode |
| `php artisan db:seed --class="Tests\Seeders\DataUjiSeeder"` | Menambah akun uji untuk semua peran dan vendor uji; kata sandi akun `admin.upa` ikut diganti menjadi `password`. **Hanya untuk komputer pengembangan**, jangan di server |
| `php artisan route:list --except-vendor` | Melihat semua alamat halaman |
| `npm run build` | Menyusun ulang CSS/JS setelah diubah |
