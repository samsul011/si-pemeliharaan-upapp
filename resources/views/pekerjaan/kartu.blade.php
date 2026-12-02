{{-- Vendor: mengisi Kartu Laporan Hasil Perbaikan (foto, uraian, tanggal, material, biaya). Setelah dikirim, pekerjaan Selesai. --}}
<x-layouts.app judul="Kartu Hasil Perbaikan">
    <x-judul-halaman judul="Kartu Hasil Perbaikan" :keterangan="$laporan->aset->kode_aset.' · No. Laporan Kerusakan '.$laporan->nomor" />

    @if ($catatanKembali)
        <div class="mb-5 rounded-xl border border-orange-300 bg-orange-50 px-4 py-3 text-orange-900" role="alert">
            <p class="font-semibold">Kartu dikembalikan</p>
            <p>{{ $catatanKembali }}</p>
        </div>
    @endif

    <section class="kartu mb-5" aria-label="Data alat">
        <dl class="grid gap-x-6 gap-y-2 sm:grid-cols-2 lg:grid-cols-3">
            <div><dt class="text-sm text-redup">Nama alat / mesin</dt><dd class="font-semibold">{{ $laporan->aset->nama }}</dd></div>
            <div><dt class="text-sm text-redup">Kode alat</dt><dd>{{ $laporan->aset->kode_aset }}</dd></div>
            <div><dt class="text-sm text-redup">Gedung</dt><dd>{{ $laporan->aset->ruang->gedung->nama }}</dd></div>
            <div><dt class="text-sm text-redup">Lokasi</dt><dd>{{ $laporan->aset->ruang->nama }}{{ $laporan->aset->ruang->lantai ? ' · '.$laporan->aset->ruang->lantai : '' }}</dd></div>
            <div><dt class="text-sm text-redup">Jurusan / unit</dt><dd>{{ $laporan->unit?->nama ?? '—' }}</dd></div>
            <div class="sm:col-span-2 lg:col-span-3"><dt class="text-sm text-redup">Kerusakan dilaporkan</dt><dd>{{ $laporan->jenis_kerusakan }}</dd></div>
        </dl>
    </section>

    @php($fotoAda = $kartu?->foto ?? collect())
    <form method="POST" action="{{ route('kartu.store', $laporan) }}" class="space-y-5" enctype="multipart/form-data" novalidate>
        @csrf
        <div class="kartu max-w-md">
            <label for="nama_teknisi" class="label">Nama teknisi pelaksana</label>
            <input id="nama_teknisi" name="nama_teknisi" value="{{ old('nama_teknisi', $kartu?->nama_teknisi ?? auth()->user()->name) }}" class="isian">
            <x-galat untuk="nama_teknisi" />
        </div>

        <fieldset class="kartu space-y-6" aria-describedby="ket-foto">
            <legend class="sr-only">Foto dokumentasi</legend>
            <div>
                <h2 class="text-lg font-bold">Foto dokumentasi</h2>
                <p id="ket-foto" class="text-sm text-redup">Foto diambil dengan kamera atau dipilih dari galeri, lalu diberi cap tanggal, jam, serta kode alat.</p>
            </div>

            @foreach (\App\Models\FotoKegiatan::PERBAIKAN as $jenis => $judul)
                <div class="space-y-3 {{ $loop->first ? '' : 'border-t border-garis pt-5' }}">
                    @include('perawatan._kamera', [
                        'jenis' => $jenis, 'judul' => $judul, 'kodeAset' => $laporan->aset->kode_aset,
                        'fotoAda' => $fotoAda->where('jenis', $jenis)->values(), 'maks' => \App\Models\FotoKegiatan::MAKS_PERBAIKAN,
                        'urlFoto' => fn ($f) => route('perbaikan.foto', [$laporan, $f]),
                    ])
                    <div class="max-w-md">
                        <label for="kegiatan_{{ $jenis }}" class="label">Nama kegiatan di bawah foto <span class="font-normal text-redup">(opsional)</span></label>
                        <input id="kegiatan_{{ $jenis }}" name="kegiatan_{{ $jenis }}" class="isian" maxlength="60"
                               value="{{ old('kegiatan_'.$jenis, $jenis === 'sebelum' ? $kartu?->kegiatan_sebelum : $kartu?->kegiatan_sesudah) }}"
                               placeholder="{{ $jenis === 'sebelum' ? 'mis. Bongkar AC' : 'mis. Pasang AC' }}">
                        <x-galat :untuk="'kegiatan_'.$jenis" />
                    </div>
                </div>
            @endforeach

            <div class="border-t border-garis pt-5">
                @include('perawatan._riwayat', [
                    'riwayatAda' => $fotoAda->firstWhere('jenis', \App\Models\FotoKegiatan::KARTU_RIWAYAT),
                    'kodeAset' => $laporan->aset->kode_aset,
                    'urlFoto' => fn ($f) => route('perbaikan.foto', [$laporan, $f]),
                ])
            </div>
        </fieldset>

        <fieldset class="kartu grid gap-4 sm:grid-cols-2">
            <legend class="sr-only">Hasil pekerjaan</legend>
            <div class="sm:col-span-2">
                <label for="uraian_pekerjaan" class="label">Uraian pekerjaan</label>
                <textarea id="uraian_pekerjaan" name="uraian_pekerjaan" rows="4" class="isian py-2"
                          placeholder="mis. Membongkar unit indoor, mengganti kapasitor, mengisi freon R32, memasang kembali.">{{ old('uraian_pekerjaan', $kartu?->uraian_pekerjaan) }}</textarea>
                <x-galat untuk="uraian_pekerjaan" />
            </div>
            <div>
                <label for="tanggal_pengerjaan" class="label">Tanggal pengerjaan</label>
                <input id="tanggal_pengerjaan" name="tanggal_pengerjaan" type="date" class="isian" max="{{ now()->format('Y-m-d') }}"
                       value="{{ old('tanggal_pengerjaan', $kartu?->tanggal_pengerjaan?->format('Y-m-d') ?? now()->format('Y-m-d')) }}">
                <x-galat untuk="tanggal_pengerjaan" />
            </div>
        </fieldset>

        <x-isian-material :baris="old('material', $kartu?->material?->map(fn ($m) => ['nama' => $m->nama, 'kode' => $m->kode, 'harga' => $m->harga])->all() ?? [])" />

        <div class="flex flex-wrap gap-2">
            <button class="tombol">Kirim kartu</button>
            <a href="{{ route('pekerjaan.index') }}" class="tombol-garis">Batal</a>
        </div>
    </form>
</x-layouts.app>
