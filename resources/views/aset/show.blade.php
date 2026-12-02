<x-layouts.app :judul="$aset->kode_aset">
    <x-judul-halaman :judul="$aset->kode_aset" :keterangan="$aset->nama">
        @if (auth()->user()->punyaPeran('admin_upa'))
            <a href="{{ route('aset.edit', $aset) }}" class="tombol">Ubah data</a>
        @endif
        <a href="{{ route('aset.index') }}" class="tombol-garis">Kembali</a>
    </x-judul-halaman>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-[2fr_3fr]">
        <section class="kartu" aria-labelledby="judul-data">
            <h2 id="judul-data" class="mb-3 text-lg font-bold">Data aset</h2>
            <dl class="grid grid-cols-[140px_1fr] gap-x-4 gap-y-2.5">
                <dt class="text-redup">Kategori</dt><dd>{{ $aset->kategori->label() }}</dd>
                <dt class="text-redup">Nama</dt><dd>{{ $aset->nama }}</dd>
                <dt class="text-redup">Gedung</dt><dd>{{ $aset->ruang->gedung->nama }}</dd>
                <dt class="text-redup">Ruang</dt><dd>{{ $aset->ruang->nama }}</dd>
                <dt class="text-redup">Lantai</dt><dd>{{ $aset->ruang->lantai ?? '—' }}</dd>
                <dt class="text-redup">Jenis</dt><dd>{{ $aset->jenis ?? '—' }}</dd>
                <dt class="text-redup">Kapasitas</dt><dd>{{ $aset->kapasitas ?? '—' }}</dd>
                <dt class="text-redup">Merek</dt><dd>{{ $aset->merek ?? '—' }}</dd>
                <dt class="text-redup">No. inventaris</dt><dd>{{ $aset->no_inventaris ?? 'Belum ada' }}</dd>
                @if ($aset->kategori === \App\Enums\KategoriAset::Ac)
                    <dt class="text-redup">Kelompok rotasi</dt><dd>{{ $aset->ruang->gedung->kelompokRotasi?->nama ?? '—' }}</dd>
                @endif
                <dt class="text-redup">Status</dt><dd>{{ $aset->aktif ? 'Aktif' : 'Nonaktif' }}</dd>
                @if ($aset->keterangan)
                    <dt class="text-redup">Keterangan</dt><dd>{{ $aset->keterangan }}</dd>
                @endif
            </dl>
        </section>

        <section class="kartu" aria-labelledby="judul-riwayat">
            <h2 id="judul-riwayat" class="mb-3 text-lg font-bold">Riwayat perbaikan dan perawatan</h2>

            <dl class="mb-4 grid grid-cols-3 gap-2 text-center">
                <div class="rounded-xl bg-latar px-2 py-2.5">
                    <dt class="text-sm text-redup">Perbaikan</dt>
                    <dd class="text-xl font-bold tabular-nums">{{ $jumlahPerbaikan }}×</dd>
                </div>
                <div class="rounded-xl bg-latar px-2 py-2.5">
                    <dt class="text-sm text-redup">Perawatan</dt>
                    <dd class="text-xl font-bold tabular-nums">{{ $jumlahPerawatan }}×</dd>
                </div>
                <div class="rounded-xl bg-latar px-2 py-2.5">
                    <dt class="text-sm text-redup">Total biaya</dt>
                    <dd class="text-lg font-bold"><x-rupiah :nilai="$totalBiaya" /></dd>
                </div>
            </dl>

            @forelse ($riwayat as $r)
                <div class="flex flex-wrap items-start justify-between gap-2 border-b border-garis py-2.5 last:border-0">
                    <div class="min-w-0">
                        <p>
                            <span class="mr-1 rounded-md px-1.5 py-0.5 text-xs font-semibold {{ $r['jenis'] === 'Perbaikan' ? 'bg-amber-100 text-amber-900' : 'bg-mint text-hijau-tua' }}">{{ $r['jenis'] }}</span>
                            <a href="{{ $r['url'] }}" class="tautan">{{ $r['nomor'] }}</a>
                        </p>
                        <p class="mt-0.5 text-sm text-redup">
                            {{ $r['tanggal']->translatedFormat('j F Y') }} · {{ \Illuminate\Support\Str::limit($r['uraian'], 60) }}
                            @if ($r['vendor']) · {{ $r['vendor'] }}@endif
                        </p>
                    </div>
                    <div class="text-right">
                        @if ($r['jenis'] === 'Perbaikan')
                            <x-status-badge :status="$r['status']" />
                        @else
                            <x-status-kartu :status="$r['status']" />
                        @endif
                        @if ($r['biaya'] !== null)
                            <p class="mt-1 text-sm"><x-rupiah :nilai="$r['biaya']" /></p>
                        @endif
                    </div>
                </div>
            @empty
                <p class="text-redup">Belum ada riwayat perbaikan atau perawatan.</p>
            @endforelse
        </section>
    </div>
</x-layouts.app>
