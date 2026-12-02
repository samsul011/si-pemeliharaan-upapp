{{-- Tab penyaring tingkat kerusakan. $url = fn (?string $tingkat) => alamat; $jumlah = [nilai => jumlah]; $aktif = TingkatKerusakan|null --}}
@props(['url', 'jumlah', 'aktif' => null])
<nav class="mb-5 flex flex-wrap items-center gap-2" aria-label="Tingkat kerusakan">
    <span class="text-sm font-semibold text-redup">Tingkat kerusakan:</span>
    <a href="{{ $url(null) }}" @if (! $aktif) aria-current="page" @endif
       class="inline-flex items-center gap-2 rounded-xl px-3 py-1.5 text-sm font-semibold {{ ! $aktif ? 'bg-hijau text-white' : 'bg-white text-teks ring-1 ring-garis hover:ring-hijau' }}">
        Semua <span class="rounded-full bg-black/10 px-2 tabular-nums">{{ array_sum($jumlah) }}</span>
    </a>
    @foreach (\App\Enums\TingkatKerusakan::cases() as $t)
        <a href="{{ $url($t->value) }}" @if ($aktif === $t) aria-current="page" @endif
           class="inline-flex items-center gap-2 rounded-xl px-3 py-1.5 text-sm font-semibold {{ $aktif === $t ? $t->warnaTab() : 'ring-1 '.$t->warna() }}">
            {{ ucfirst($t->value) }} <span class="rounded-full bg-black/10 px-2 tabular-nums">{{ $jumlah[$t->value] ?? 0 }}</span>
        </a>
    @endforeach
</nav>
