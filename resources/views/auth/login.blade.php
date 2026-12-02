<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b3b26">
    <title>Masuk · {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('images/logo-polnes.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="grid min-h-screen place-items-center bg-hijau-tua px-4 py-10"
      style="font-family: 'Plus Jakarta Sans Variable', ui-sans-serif, system-ui, sans-serif;">
@if (file_exists(public_path('images/latar-login.jpg')))
    {{--
        Foto latar halaman masuk, digelapkan dengan lapisan hijau agar tulisan tetap terbaca.
        Untuk mengganti foto: timpa file public/images/latar-login.jpg (sebaiknya lebar >= 1600 piksel).
        Untuk mengatur gelapnya: ubah angka .55 dan .80 (0 = bening, 1 = hijau penuh).
    --}}
    <div aria-hidden="true"
         style="position: fixed; inset: 0; z-index: 0;
                background: linear-gradient(rgba(11, 59, 38, .55), rgba(11, 59, 38, .80)),
                            url('{{ asset('images/latar-login.jpg') }}') center / cover no-repeat;"></div>
@endif
<main class="relative w-full max-w-md" style="z-index: 1;">
    <div class="mb-6 flex items-center gap-3 text-white">
        <span class="grid size-14 place-items-center rounded-2xl bg-white p-1.5">
            <img src="{{ asset('images/logo-polnes.png') }}" alt="Logo Politeknik Negeri Samarinda" class="h-11 w-auto">
        </span>
        <div class="leading-tight">
            <p class="text-lg font-bold">UPA Perawatan dan Perbaikan</p>
            <p class="text-white/75">Politeknik Negeri Samarinda</p>
        </div>
    </div>

    {{-- Kartu kaca (gaya di resources/css/app.css: .kartu-kaca, .isian-kaca, .tombol-aksen) --}}
    <div class="kartu-kaca p-6 sm:p-10">
        <h1 class="text-3xl font-extrabold">Masuk</h1>
        <p class="mt-1.5 text-white/80">Gunakan akun yang diberikan Admin UPA.</p>

        <form method="POST" action="{{ route('login') }}" class="mt-7 space-y-5" novalidate>
            @csrf
            <div>
                <label for="username" class="mb-2 block text-sm font-semibold">Nama pengguna</label>
                <input id="username" name="username" type="text" value="{{ old('username') }}"
                       class="isian-kaca" autocomplete="username" autocapitalize="none" required autofocus
                       @error('username') aria-invalid="true" aria-describedby="username-error" @enderror>
                @error('username')
                    <p id="username-error" class="mt-1.5 text-sm font-medium text-red-200">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="password" class="mb-2 block text-sm font-semibold">Kata sandi</label>
                <div class="relative">
                    <input id="password" name="password" type="password" class="isian-kaca pr-14"
                           autocomplete="current-password" required
                           @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                    <button type="button" data-lihat-sandi="password" aria-label="Tampilkan kata sandi" aria-pressed="false"
                            class="absolute inset-y-0 right-1 my-auto grid size-11 place-items-center rounded-xl text-hijau-tua/80 hover:bg-black/5">
                        <svg data-ikon="lihat" aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg data-ikon="sembunyi" aria-hidden="true" class="hidden size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3l18 18"/><path d="M10.6 5.1A10.4 10.4 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4.1M6.6 6.6A16.6 16.6 0 0 0 2 12s3.6 7 10 7a9.7 9.7 0 0 0 5.4-1.6"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                    </button>
                </div>
                @error('password')
                    <p id="password-error" class="mt-1.5 text-sm font-medium text-red-200">{{ $message }}</p>
                @enderror
            </div>
            <label class="flex min-h-11 items-center gap-3 text-white/90">
                <input type="checkbox" name="ingat" value="1" class="size-5 accent-[#b5e06b]"> Ingat saya di perangkat ini
            </label>
            <button type="submit" class="tombol-aksen w-full">
                Masuk
                <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </button>
            <p class="text-sm text-white/75">Lupa kata sandi? Hubungi Admin UPA.</p>
        </form>
    </div>
</main>
</body>
</html>
