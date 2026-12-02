<x-layouts.app judul="Data">
    <x-judul-halaman judul="Data">
        @if (auth()->user()->punyaPeran('admin_upa'))
            <a href="{{ route('aset.create') }}" class="tombol"><x-ikon nama="plus" /> Tambah</a>
        @endif
    </x-judul-halaman>
    @include('master._tab')

    <form method="GET" class="kartu mb-5 grid gap-3 p-4 md:grid-cols-[1fr_220px_240px_auto]" role="search">
        <div>
            <label for="q" class="label">Cari</label>
            <input id="q" name="q" value="{{ $cari }}" class="isian" placeholder="Kode, nama, merek, ruang">
        </div>
        <div>
            <label for="kategori" class="label">Kategori</label>
            <select id="kategori" name="kategori" class="isian">
                <option value="">Semua kategori</option>
                @foreach (\App\Enums\KategoriAset::cases() as $k)
                    <option value="{{ $k->value }}" @selected($kategori === $k)>{{ $k->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="gedung_id" class="label">Gedung</label>
            <select id="gedung_id" name="gedung_id" class="isian">
                <option value="">Semua gedung</option>
                @foreach ($gedungList as $g)
                    <option value="{{ $g->id }}" @selected($gedungId === $g->id)>{{ $g->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-end gap-2">
            <button class="tombol">Terapkan</button>
            @if ($cari !== '' || $kategori || $gedungId)
                <a href="{{ route('aset.index') }}" class="tombol-garis">Reset</a>
            @endif
        </div>
    </form>

    <p class="mb-3 text-redup">{{ number_format($aset->total(), 0, ',', '.') }} aset ditemukan.</p>

    @if ($aset->isEmpty())
        <x-kosong>Tidak ada aset yang cocok.</x-kosong>
    @else
        <div class="kartu overflow-x-auto p-0">
            <table class="tabel">
                <thead>
                    <tr><th>Kode</th><th>Nama</th><th>Gedung</th><th>Ruang</th><th>Lantai</th><th>Merek</th><th>Status</th></tr>
                </thead>
                <tbody>
                    @foreach ($aset as $a)
                        <tr class="hover:bg-latar/50">
                            <td class="whitespace-nowrap"><a href="{{ route('aset.show', $a) }}" class="tautan">{{ $a->kode_aset }}</a></td>
                            <td>{{ $a->nama }}</td>
                            <td>{{ $a->ruang->gedung->nama }}</td>
                            <td>{{ $a->ruang->nama }}</td>
                            <td class="whitespace-nowrap">{{ $a->ruang->lantai ?? '—' }}</td>
                            <td>{{ $a->merek ?? '—' }}</td>
                            <td>{{ $a->aktif ? 'Aktif' : 'Nonaktif' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-5">{{ $aset->links() }}</div>
    @endif
</x-layouts.app>
