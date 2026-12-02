{{-- Vendor: pekerjaan perbaikan. Vendor mengisi kartu hasil (foto, uraian, material, biaya); setelah dikirim pekerjaan Selesai. --}}
<x-layouts.app judul="Pekerjaan Perbaikan">
    <x-judul-halaman judul="Pekerjaan Perbaikan" />

    <section class="mb-8" aria-labelledby="judul-kerja">
        <h2 id="judul-kerja" class="mb-3 text-lg font-bold">Perlu dikerjakan ({{ $dikerjakan->count() }})</h2>
        @forelse ($dikerjakan as $l)
            @php($kartu = $l->kartuPerbaikan)
            <article class="kartu mb-3 p-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-hijau-gelap">{{ $l->jadwal_mulai?->translatedFormat('l, j F Y · H.i') }}–{{ $l->jadwal_selesai?->format('H.i') }}</p>
                        <p class="mt-1 text-lg font-bold">{{ $l->aset->nama }}</p>
                        <p class="text-redup">{{ $l->aset->ruang->gedung->nama }} · {{ $l->aset->ruang->nama }}{{ $l->aset->ruang->lantai ? ' · '.$l->aset->ruang->lantai : '' }}</p>
                        <p class="text-sm text-redup">{{ $l->nomor }} · {{ $l->aset->kode_aset }}</p>
                    </div>
                    @if ($kartu)
                        <x-status-kartu :status="$kartu->status" />
                    @else
                        <x-status-badge :status="$l->status" />
                    @endif
                </div>
                <p class="mt-2">{{ $l->jenis_kerusakan }}</p>
                @if ($kartu?->catatan_kembali)
                    <p class="mt-3 rounded-xl border border-orange-300 bg-orange-50 px-3 py-2 text-sm text-orange-900">
                        <span class="font-semibold">Kartu dikembalikan:</span> {{ $kartu->catatan_kembali }}
                    </p>
                @endif
                <div class="mt-3 flex flex-wrap gap-2">
                    <a href="{{ route('kartu.edit', $l) }}" class="tombol">Isi kartu hasil</a>
                    <a href="{{ route('laporan.show', $l) }}" class="tombol-garis">Detail</a>
                </div>
            </article>
        @empty
            <x-kosong>Tidak ada pekerjaan yang perlu dikerjakan.</x-kosong>
        @endforelse
    </section>

    <section aria-labelledby="judul-selesai">
        <h2 id="judul-selesai" class="mb-3 text-lg font-bold">Selesai</h2>
        @if ($selesai->isEmpty())
            <x-kosong>Belum ada pekerjaan yang selesai.</x-kosong>
        @else
            <ul class="grid gap-3 lg:grid-cols-2">
                @foreach ($selesai as $l)
                    @component('laporan._kartu', ['l' => $l])
                        <div class="mt-3 flex flex-wrap gap-2 border-t border-garis pt-3">
                            <a href="{{ route('cetak.laporan', $l) }}" target="_blank" rel="noopener" class="tombol-garis min-h-10 px-3 text-sm">Cetak kartu (PDF)</a>
                        </div>
                    @endcomponent
                @endforeach
            </ul>
        @endif
    </section>
</x-layouts.app>
