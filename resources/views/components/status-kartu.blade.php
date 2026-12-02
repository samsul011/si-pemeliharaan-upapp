@props(['status' => null])
@php
    [$teks, $warna] = match ($status) {
        \App\Enums\StatusKartu::MenungguIsian => ['Menunggu kartu', 'bg-amber-100 text-amber-900 ring-amber-300'],
        \App\Enums\StatusKartu::Dikembalikan => ['Dikembalikan', 'bg-red-50 text-red-800 ring-red-200'],
        \App\Enums\StatusKartu::Selesai => ['Selesai', 'bg-muda text-hijau-tua ring-hijau/40'],
        default => ['Belum', 'bg-white text-redup ring-garis'],
    };
@endphp
<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full px-2.5 py-0.5 text-sm font-semibold ring-1 ring-inset whitespace-nowrap $warna"]) }}>{{ $teks }}</span>
