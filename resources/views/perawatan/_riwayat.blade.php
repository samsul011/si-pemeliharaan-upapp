{{--
    Foto kartu riwayat (opsional): satu foto, mengganti yang lama bila diambil lagi.
    Dipakai form kartu perawatan dan form kartu hasil perbaikan vendor.
    Variabel: $riwayatAda (FotoKegiatan|null), $kodeAset, $urlFoto (fn FotoKegiatan => url)
--}}
            <div class="max-w-xs">
                <p class="font-bold">Foto kartu riwayat <span class="font-normal text-redup">(opsional)</span></p>
                <div class="mb-2 mt-2 grid aspect-[4/3] place-items-center overflow-hidden rounded-xl border border-dashed border-garis bg-latar">
                    <img id="pratinjau-kartu_riwayat" alt="Pratinjau foto kartu riwayat"
                         class="size-full object-cover {{ $riwayatAda ? '' : 'hidden' }}"
                         @if ($riwayatAda) src="{{ $urlFoto($riwayatAda) }}" @endif>
                    @unless ($riwayatAda)
                        <span data-kosong="kartu_riwayat" class="px-3 text-center text-sm text-redup">Foto kartu yang ditempel di unit</span>
                    @endunless
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <label class="tombol-garis cursor-pointer has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-hijau">
                        <svg aria-hidden="true" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/></svg>
                        Kamera
                        <input type="file" accept="image/*" capture="environment" class="sr-only" data-ke="kartu_riwayat" aria-label="Ambil foto dengan kamera">
                    </label>
                    <label class="tombol-garis cursor-pointer has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-hijau">
                        <svg aria-hidden="true" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-5-5L5 21"/></svg>
                        Galeri
                        <input id="kartu_riwayat" name="kartu_riwayat" type="file" accept="image/*" class="sr-only" aria-label="Pilih foto kartu riwayat dari galeri"
                               data-kompres data-pratinjau="pratinjau-kartu_riwayat" data-cap="Kartu riwayat · {{ $kodeAset }}">
                    </label>
                </div>
                <button type="button" class="mt-1 hidden min-h-11 text-sm font-semibold text-red-700" data-batal-pilihan="kartu_riwayat">Hapus foto baru ini</button>
                <p class="mt-1 hidden text-sm text-red-700" data-galat-foto="kartu_riwayat" role="alert"></p>
                @if ($riwayatAda)
                    <label class="mt-1 flex min-h-11 items-center gap-2 text-sm text-red-700">
                        <input type="checkbox" name="hapus_foto[]" value="{{ $riwayatAda->id }}" class="size-5 accent-red-600"> Hapus foto ini
                    </label>
                @endif
                <x-galat untuk="kartu_riwayat" />
            </div>
