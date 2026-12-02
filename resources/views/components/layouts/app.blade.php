<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b3b26">
    <title>{{ isset($judul) ? $judul.' · ' : '' }}{{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('images/logo-polnes.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
@php
    $user = auth()->user();
    $menu = \App\Support\Menu::untuk($user->peran);
@endphp

<div class="md:flex">
    {{-- Sidebar (laptop) --}}
    <aside class="hidden md:sticky md:top-0 md:flex md:h-screen md:w-72 md:shrink-0 md:flex-col md:overflow-y-auto bg-hijau-tua text-white">
        <div class="flex items-center gap-3 px-5 py-4">
            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-white p-1">
                <img src="{{ asset('images/logo-polnes.png') }}" alt="" class="h-9 w-auto object-contain">
            </span>
            <div class="leading-tight">
                <p class="font-bold">UPA Perawatan &amp; Perbaikan</p>
                <p class="text-sm text-white/70">Politeknik Negeri Samarinda</p>
            </div>
        </div>
        <nav class="flex grow flex-col gap-1 px-3 pb-3" aria-label="Menu utama">
            @foreach ($menu as $item)
                <x-menu-item :item="$item" />
            @endforeach
        </nav>
        <div class="mx-3 border-t-2 border-white/25 px-1 py-4">
            <p class="truncate font-semibold">{{ $user->name }}</p>
            {{-- Akun jurusan/unit dipakai bersama, jadi tidak memiliki menu Akun saya. --}}
            @unless ($user->punyaPeran('pelapor'))
                <a href="{{ route('akun.edit') }}" @if (request()->routeIs('akun.*')) aria-current="page" @endif
                   class="mt-3 flex min-h-11 items-center gap-3 rounded-xl px-3 {{ request()->routeIs('akun.*') ? 'bg-white/15 text-white' : 'text-white/85 hover:bg-white/10 hover:text-white' }}">
                    <x-ikon nama="user" /> Akun saya
                </a>
            @endunless
            <form method="POST" action="{{ route('logout') }}" @class(['mt-3' => $user->punyaPeran('pelapor')])>
                @csrf
                <button type="submit" class="flex min-h-11 w-full items-center gap-3 rounded-xl px-3 text-white/85 hover:bg-white/10 hover:text-white">
                    <x-ikon nama="logout" /> Keluar
                </button>
            </form>
        </div>
    </aside>

    {{-- Bilah atas dan menu (ponsel) --}}
    <header class="sticky top-0 z-20 bg-hijau-tua text-white md:hidden">
        <details class="group">
            <summary class="flex min-h-16 cursor-pointer list-none items-center gap-3 px-4 [&::-webkit-details-marker]:hidden">
                <span class="grid size-10 shrink-0 place-items-center rounded-lg bg-white p-1">
                    <img src="{{ asset('images/logo-polnes.png') }}" alt="" class="h-8 w-auto object-contain">
                </span>
                <span class="min-w-0 grow leading-tight">
                    <span class="block font-bold">UPA.PP</span>
                    <span class="block truncate text-sm text-white/70">{{ $user->name }}</span>
                </span>
                <span class="grid size-11 shrink-0 place-items-center rounded-xl hover:bg-white/10" aria-label="Buka menu">
                    <x-ikon nama="menu" kelas="size-6" />
                </span>
            </summary>
            <nav class="flex flex-col gap-1 border-t border-white/10 px-3 pt-2 pb-3" aria-label="Menu utama">
                @foreach ($menu as $item)
                    <x-menu-item :item="$item" />
                @endforeach
                <hr class="my-2 border-t-2 border-white/25" aria-hidden="true">
                @unless ($user->punyaPeran('pelapor'))
                    <a href="{{ route('akun.edit') }}" class="flex min-h-11 items-center gap-3 rounded-xl px-3 text-white/85 hover:bg-white/10">
                        <x-ikon nama="user" /> Akun saya
                    </a>
                @endunless
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="flex min-h-11 w-full items-center gap-3 rounded-xl px-3 text-white/85 hover:bg-white/10">
                        <x-ikon nama="logout" /> Keluar
                    </button>
                </form>
            </nav>
        </details>
    </header>

    {{-- Motif latar: public/images/motif-*.svg, ukuran diatur di resources/css/app.css (.latar-motif) --}}
    <main class="latar-motif min-w-0 grow px-4 py-6 md:px-8 md:py-8"
          style="background-image: url('{{ asset('images/motif-kanan-atas.svg') }}'), url('{{ asset('images/motif-kiri-bawah.svg') }}');">
        <div class="mx-auto max-w-6xl">
            @if (session('pesan'))
                <div class="mb-5 rounded-xl border border-hijau/30 bg-muda px-4 py-3 text-hijau-tua" role="status">
                    {{ session('pesan') }}
                </div>
            @endif

            {{ $slot }}
        </div>
    </main>
</div>
</body>
</html>
