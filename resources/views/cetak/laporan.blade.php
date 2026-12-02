{{--
    Halaman 1 (A4) sesuai formulir FM-Polnes-11-02-03/R3:
      atas  = Laporan Kerusakan
      bawah = Kartu Laporan Hasil Perbaikan (kosong bila belum diisi vendor)
    Halaman 2 = lembar foto dokumentasi kegiatan perbaikan (cetak/_foto-perbaikan), bila sudah ada foto dari vendor.
    Isi halaman ada di cetak/_laporan-isi. Data dari CetakController::laporan().
--}}
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Kerusakan {{ $laporan->nomor }}</title>
    @include('cetak._gaya')
</head>
<body>
@include('cetak._laporan-isi')
</body>
</html>
