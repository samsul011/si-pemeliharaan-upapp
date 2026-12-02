{{--
    Beberapa laporan perbaikan sekaligus (arsip kartu di menu Rekap), setiap laporan mulai di halaman baru.
    $daftar: list of ['laporan' => ..., 'kartu' => ..., 'grupFoto' => [...]]
    Data dari CetakController::arsipPerbaikan().
--}}
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $judul }}</title>
    @include('cetak._gaya')
</head>
<body>
@foreach ($daftar as $item)
    <div class="{{ $loop->first ? '' : 'halaman-baru' }}">
        @include('cetak._laporan-isi', $item)
    </div>
@endforeach
</body>
</html>
