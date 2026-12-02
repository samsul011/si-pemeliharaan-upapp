<x-layouts.app :judul="$kartu->nomor">
    <x-judul-halaman :judul="'Kartu Perawatan '.$kartu->nomor" :keterangan="config('upa.kode_formulir.kartu_perawatan').' · Periode '.$kartu->jadwalPerawatan->nama">
        <x-status-kartu :status="$kartu->status" class="self-center" />
        <a href="{{ route('cetak.kartu-perawatan', $kartu) }}" class="tombol-garis" target="_blank" rel="noopener">Cetak (PDF)</a>
        <a href="{{ url()->previous() }}" class="tombol-garis">Kembali</a>
    </x-judul-halaman>

    <div class="max-w-4xl space-y-5">
        @if ($kartu->status === \App\Enums\StatusKartu::Dikembalikan && $kartu->catatan_kembali)
            <div class="rounded-xl border border-orange-300 bg-orange-50 px-4 py-3 text-orange-900" role="alert">
                <p class="font-semibold">Kartu dikembalikan</p>
                <p>{{ $kartu->catatan_kembali }}</p>
            </div>
        @endif
        <div>
            <section class="kartu" aria-labelledby="judul-isi">
                <h2 id="judul-isi" class="mb-3 text-lg font-bold">Isi kartu</h2>
                <dl class="grid gap-x-6 gap-y-2.5 sm:grid-cols-[180px_1fr]">
                    <dt class="text-redup">Nama alat / mesin</dt><dd class="font-semibold">{{ $kartu->aset->nama }}</dd>
                    <dt class="text-redup">Kode alat</dt><dd><a href="{{ auth()->user()->punyaPeran('admin_upa') ? route('aset.show', $kartu->aset) : '#' }}" class="tautan">{{ $kartu->aset->kode_aset }}</a></dd>
                    <dt class="text-redup">No. inventaris</dt><dd>{{ $kartu->aset->no_inventaris ?: '—' }}</dd>
                    <dt class="text-redup">Lokasi</dt><dd>{{ $kartu->aset->ruang->gedung->nama }} · {{ $kartu->aset->ruang->nama }}</dd>
                    <dt class="text-redup">Jurusan / unit</dt><dd>{{ $kartu->aset->ruang->gedung->unit?->nama ?? '—' }}</dd>
                    <dt class="text-redup">Tanggal perawatan</dt><dd>{{ $kartu->tanggal->translatedFormat('l, j F Y') }}</dd>
                    <dt class="text-redup">Pelaksana</dt><dd>{{ $kartu->nama_teknisi }} ({{ $kartu->vendor->nama }})</dd>
                    <dt class="text-redup">Uraian pekerjaan</dt><dd class="whitespace-pre-line">{{ $kartu->uraian_pekerjaan ?: 'Belum diisi' }}</dd>
                    @if ($kartu->pengisi)
                        <dt class="text-redup">Diisi oleh</dt><dd>{{ $kartu->pengisi->name }} (UPA)</dd>
                    @endif
                </dl>
                <div class="mt-4 overflow-x-auto">
                    <table class="tabel">
                        <thead><tr><th>Material / suku cadang</th><th>Kode alat</th><th class="text-right">Harga</th></tr></thead>
                        <tbody>
                            @forelse ($kartu->material as $m)
                                <tr><td>{{ $m->nama }}</td><td>{{ $m->kode ?: '—' }}</td><td class="text-right"><x-rupiah :nilai="$m->harga" /></td></tr>
                            @empty
                                <tr><td colspan="3" class="text-redup">Tanpa material.</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot><tr><td colspan="2" class="font-bold">Biaya</td><td class="text-right font-bold"><x-rupiah :nilai="$kartu->total_biaya" /></td></tr></tfoot>
                    </table>
                </div>
            </section>
        </div>

        <section class="kartu" aria-labelledby="judul-foto">
            <h2 id="judul-foto" class="mb-3 text-lg font-bold">Foto dokumentasi</h2>
            @if ($kartu->foto->isEmpty())
                <p class="text-redup">Belum ada foto dokumentasi.</p>
            @else
                @php($namaJenis = \App\Models\FotoKegiatan::CLEANING + ['pekerjaan' => 'Foto pekerjaan', 'kartu_riwayat' => 'Kartu riwayat'])
                @php($urutJenis = array_flip(array_keys($namaJenis)))
                <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                    @foreach ($kartu->foto->sortBy(fn ($f) => [$urutJenis[$f->jenis] ?? 9, $f->urutan])->values() as $f)
                        @php($label = $f->jenis === 'kartu_riwayat' ? 'Kartu riwayat' : ($namaJenis[$f->jenis] ?? 'Foto').' '.$f->urutan)
                        <figure class="m-0">
                            <a href="{{ route('perawatan.foto', [$kartu, $f]) }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-xl border border-garis">
                                <img src="{{ route('perawatan.foto', [$kartu, $f]) }}" alt="{{ $label }}" class="aspect-[4/3] w-full object-cover" loading="lazy">
                            </a>
                            <figcaption class="mt-1.5 text-sm text-redup">{{ $label }}</figcaption>
                        </figure>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</x-layouts.app>
