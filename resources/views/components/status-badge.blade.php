@props(['status'])
@php
    $warna = match ($status) {
        \App\Enums\StatusLaporan::Dilaporkan => 'bg-amber-100 text-amber-900 ring-amber-300',
        \App\Enums\StatusLaporan::Disetujui => 'bg-sky-100 text-sky-900 ring-sky-300',
        \App\Enums\StatusLaporan::Dikerjakan => 'bg-violet-100 text-violet-900 ring-violet-300',
        \App\Enums\StatusLaporan::Selesai => 'bg-muda text-hijau-tua ring-hijau/40',
    };
@endphp
<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full px-2.5 py-0.5 text-sm font-semibold ring-1 ring-inset whitespace-nowrap $warna"]) }}>
    {{ $status->label() }}
</span>
