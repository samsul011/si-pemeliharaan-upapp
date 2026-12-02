{{-- Tab menu Rekap: ringkasan kegiatan dan biaya, serta arsip kartu hasil yang sudah selesai. --}}
@php($tab = [
    ...(auth()->user()->punyaPeran('vendor') ? [] : [['Ringkasan', route('rekap.index'), request()->routeIs('rekap.index')]]),
    ['Kartu Perawatan AC', route('rekap.kartu', 'perawatan'), request()->routeIs('rekap.kartu') && request()->route('jenis') === 'perawatan'],
    ['Kartu Perbaikan', route('rekap.kartu', 'perbaikan'), request()->routeIs('rekap.kartu') && request()->route('jenis') === 'perbaikan'],
])
<nav class="mb-5 flex flex-wrap gap-2" aria-label="Rekap">
    @foreach ($tab as [$label, $url, $aktif])
        <a href="{{ $url }}" @if ($aktif) aria-current="page" @endif
           class="rounded-xl px-4 py-2 font-semibold {{ $aktif ? 'bg-hijau text-white' : 'bg-white text-teks ring-1 ring-garis hover:ring-hijau' }}">{{ $label }}</a>
    @endforeach
</nav>
