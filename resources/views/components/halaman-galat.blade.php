{{-- Kerangka halaman galat (403, 404, 419, 429, 500, 503). Tidak memerlukan pengguna masuk. --}}
@props(['kode', 'judul', 'pesan'])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $judul }} · {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('images/logo-polnes.png') }}">
    @vite(['resources/css/app.css'])
</head>
<body class="grid min-h-screen place-items-center px-4">
<main class="kartu max-w-md text-center">
    <img src="{{ asset('images/logo-polnes.png') }}" alt="" class="mx-auto mb-4 h-14 w-auto">
    <p class="text-sm font-semibold text-hijau">{{ $kode }}</p>
    <h1 class="mt-1 text-2xl font-bold">{{ $judul }}</h1>
    <p class="mt-2 text-redup">{{ $pesan }}</p>
    <a href="{{ url('/') }}" class="tombol mt-6">Kembali ke Beranda</a>
</main>
</body>
</html>
