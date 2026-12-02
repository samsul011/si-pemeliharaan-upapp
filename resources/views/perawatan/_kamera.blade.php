{{--
    Satu kelompok foto (mis. Cleaning Indoor, Sebelum Perbaikan), diambil dengan kamera atau dipilih dari galeri.
    Setiap foto diberi cap tanggal, jam, dan kode alat di perangkat. Logika di resources/js/app.js ([data-unggah-foto]).
    Dipakai form foto perawatan (perawatan/form-kartu) dan foto perbaikan (pekerjaan/kartu).
    Variabel: $jenis (nama input), $judul, $fotoAda (koleksi FotoKegiatan jenis ini), $kodeAset, $maks,
              $urlFoto (fungsi FotoKegiatan -> URL gambar)
--}}
<div role="group" data-unggah-foto data-maks="{{ $maks }}" data-nama="{{ $jenis }}[]" data-cap="{{ $judul }} · {{ $kodeAset }}"
     aria-labelledby="judul-{{ $jenis }}">
    <h3 id="judul-{{ $jenis }}" class="font-bold">{{ $judul }} <span class="font-normal text-redup">({{ $maks === 1 ? 'wajib 1 foto' : 'minimal 1, maksimal '.$maks }})</span></h3>
    <div class="mt-2 grid grid-cols-2 gap-3 sm:grid-cols-4" data-galeri>
        @foreach ($fotoAda as $f)
            {{-- Foto yang sudah terkirim. Dengan JavaScript, kotak centang diganti tombol "Hapus foto". --}}
            <div class="overflow-hidden rounded-xl border border-garis bg-white" data-foto-lama>
                <img src="{{ $urlFoto($f) }}" alt="{{ $judul }} {{ $loop->iteration }}" class="aspect-[4/3] w-full object-cover">
                <label class="flex min-h-11 items-center gap-2 px-3 text-sm text-red-700">
                    <input type="checkbox" name="hapus_foto[]" value="{{ $f->id }}" class="size-5 accent-red-600" data-hapus-lama
                           @checked(in_array($f->id, old('hapus_foto', [])))>
                    Hapus foto ini
                </label>
            </div>
        @endforeach
        {{-- Tombol tambah: Kamera (langsung memotret) atau Galeri (pilih foto yang sudah ada). --}}
        <div data-tombol-tambah class="grid aspect-[4/3] grid-rows-2 gap-2">
            <label class="flex cursor-pointer items-center justify-center gap-2 rounded-xl border-2 border-dashed border-hijau/40 bg-latar text-sm font-semibold text-hijau hover:bg-mint has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-hijau">
                <svg aria-hidden="true" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/></svg>
                Kamera
                <input type="file" name="{{ $jenis }}[]" accept="image/*" capture="environment" class="sr-only" data-pemilih aria-label="{{ $judul }}: ambil foto dengan kamera">
            </label>
            <label class="flex cursor-pointer items-center justify-center gap-2 rounded-xl border-2 border-dashed border-hijau/40 bg-latar text-sm font-semibold text-hijau hover:bg-mint has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-hijau">
                <svg aria-hidden="true" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-5-5L5 21"/></svg>
                Galeri
                <input type="file" name="{{ $jenis }}[]" accept="image/*" multiple class="sr-only" data-pemilih aria-label="{{ $judul }}: pilih foto dari galeri">
            </label>
        </div>
    </div>
    <div class="mt-2 hidden flex-wrap items-center gap-2 text-sm text-redup" data-info-hapus>
        <span>Foto lama akan dihapus saat dikirim.</span>
        <button type="button" class="tautan min-h-11" data-urungkan>Urungkan</button>
    </div>
    <p class="mt-2 text-sm text-redup" data-hitung aria-live="polite"></p>
    <p class="mt-1 hidden text-sm text-red-700" data-galat-foto role="alert"></p>
    @if ($errors->has($jenis) || $errors->has($jenis.'.*'))
        <p class="mt-1.5 text-sm text-red-700">{{ $errors->first($jenis) ?: $errors->first($jenis.'.*') }}</p>
    @endif
</div>
