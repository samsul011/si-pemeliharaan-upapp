{{-- Vendor: mengisi kartu perawatan satu unit AC (foto, uraian, material, biaya). Setelah dikirim kartu Selesai. --}}
<x-layouts.app judul="Kartu Perawatan AC">
    <x-judul-halaman judul="Kartu Perawatan AC" :keterangan="$aset->kode_aset.' · Periode '.$jadwal->nama" />

    @if ($catatanKembali)
        <div class="mb-5 rounded-xl border border-orange-300 bg-orange-50 px-4 py-3 text-orange-900" role="alert">
            <p class="font-semibold">Kartu dikembalikan</p>
            <p>{{ $catatanKembali }}</p>
        </div>
    @endif

    <section class="kartu mb-5" aria-label="Data unit">
        <dl class="grid gap-x-6 gap-y-2 sm:grid-cols-2 lg:grid-cols-3">
            <div><dt class="text-sm text-redup">Nama alat / mesin</dt><dd class="font-semibold">{{ $aset->nama }}</dd></div>
            <div><dt class="text-sm text-redup">Kode alat</dt><dd>{{ $aset->kode_aset }}</dd></div>
            <div><dt class="text-sm text-redup">Gedung</dt><dd>{{ $aset->ruang->gedung->nama }}</dd></div>
            <div><dt class="text-sm text-redup">Lokasi</dt><dd>{{ $aset->ruang->nama }}{{ $aset->ruang->lantai ? ' · '.$aset->ruang->lantai : '' }}</dd></div>
            <div><dt class="text-sm text-redup">Merek / kapasitas</dt><dd>{{ $aset->merek ?? '—' }} · {{ $aset->kapasitas ?? '—' }}</dd></div>
        </dl>
    </section>

    @php($fotoAda = $kartu?->foto ?? collect())
    @php($riwayatAda = $fotoAda->firstWhere('jenis', \App\Models\FotoKegiatan::KARTU_RIWAYAT))
    <form method="POST" action="{{ route('perawatan.vendor.simpan', $aset) }}" class="space-y-5" enctype="multipart/form-data" novalidate>
        @csrf
        <div class="kartu max-w-md">
            <label for="nama_teknisi" class="label">Nama teknisi pelaksana</label>
            <input id="nama_teknisi" name="nama_teknisi" value="{{ old('nama_teknisi', $kartu?->nama_teknisi ?? $terakhir?->nama_teknisi ?? auth()->user()->name) }}" class="isian">
            <x-galat untuk="nama_teknisi" />
        </div>

        <fieldset class="kartu space-y-6" aria-describedby="ket-foto">
            <legend class="sr-only">Foto dokumentasi</legend>
            <div>
                <h2 class="text-lg font-bold">Foto dokumentasi</h2>
                <p id="ket-foto" class="text-sm text-redup">Foto diambil dengan kamera atau dipilih dari galeri, lalu diberi cap tanggal, jam, serta kode AC.</p>
            </div>

            @foreach (\App\Models\FotoKegiatan::CLEANING as $jenis => $judul)
                @include('perawatan._kamera', [
                    'jenis' => $jenis, 'judul' => $judul, 'kodeAset' => $aset->kode_aset,
                    'fotoAda' => $fotoAda->where('jenis', $jenis)->values(), 'maks' => \App\Models\FotoKegiatan::MAKS_CLEANING,
                    'urlFoto' => fn ($f) => route('perawatan.foto', [$kartu, $f]),
                ])
            @endforeach

            @include('perawatan._riwayat', [
                'riwayatAda' => $riwayatAda, 'kodeAset' => $aset->kode_aset,
                'urlFoto' => fn ($f) => route('perawatan.foto', [$kartu, $f]),
            ])
        </fieldset>

        <div class="kartu">
            <label for="uraian_pekerjaan" class="label">Uraian pekerjaan</label>
            <textarea id="uraian_pekerjaan" name="uraian_pekerjaan" rows="3" class="isian py-2">{{ old('uraian_pekerjaan', $kartu?->uraian_pekerjaan ?? $uraianTerakhir ?? 'Cleaning unit indoor dan unit outdoor.') }}</textarea>
            <x-galat untuk="uraian_pekerjaan" />
        </div>

        <x-isian-material :baris="old('material', $kartu?->material?->map(fn ($m) => ['nama' => $m->nama, 'kode' => $m->kode, 'harga' => $m->harga])->all() ?? [])" />

        <div class="flex flex-wrap gap-2">
            <button class="tombol">Kirim kartu</button>
            <a href="{{ route('perawatan.vendor', ['gedung_id' => $aset->ruang->gedung_id]) }}" class="tombol-garis">Batal</a>
        </div>
    </form>
</x-layouts.app>
