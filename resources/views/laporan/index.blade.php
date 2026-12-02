<x-layouts.app :judul="$judul">
    <x-judul-halaman :judul="$judul">
        @if (auth()->user()->punyaPeran('pelapor', 'wadir'))
            <a href="{{ route('laporan.create') }}" class="tombol"><x-ikon nama="plus" /> Buat laporan</a>
        @endif
    </x-judul-halaman>

    <x-tab-tingkat :jumlah="$jumlahTingkat" :aktif="$tingkat" :url="fn ($t) => route('laporan.index', array_filter(['q' => $cari, 'status' => $status?->value, 'tingkat' => $t]))" />

    <form method="GET" class="kartu mb-5 grid gap-3 p-4 sm:grid-cols-[1fr_200px_auto]" role="search">
        <div>
            <label for="q" class="label">Cari</label>
            <input id="q" name="q" value="{{ $cari }}" class="isian" placeholder="Nomor, kode aset, gedung, ruang, kerusakan">
        </div>
        <div>
            <label for="status" class="label">Status</label>
            <select id="status" name="status" class="isian">
                <option value="">Semua status</option>
                @foreach (\App\Enums\StatusLaporan::cases() as $s)
                    <option value="{{ $s->value }}" @selected($status === $s)>{{ $s->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-end gap-2">
            @if ($tingkat) <input type="hidden" name="tingkat" value="{{ $tingkat->value }}"> @endif
            <button class="tombol">Terapkan</button>
            @if ($cari !== '' || $status || $tingkat)
                <a href="{{ route('laporan.index') }}" class="tombol-garis">Reset</a>
            @endif
        </div>
    </form>

    @if ($laporan->isEmpty())
        <x-kosong>Belum ada laporan{{ $cari !== '' || $status || $tingkat ? ' yang cocok dengan pencarian' : '' }}.</x-kosong>
    @else
        <ul class="grid gap-3 lg:grid-cols-2">
            @foreach ($laporan as $l)
                @include('laporan._kartu', ['l' => $l])
            @endforeach
        </ul>
        <div class="mt-5">{{ $laporan->links() }}</div>
    @endif
</x-layouts.app>
