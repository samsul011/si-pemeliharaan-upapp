{{--
    Cetak Kartu Laporan Hasil Perawatan per kelas (ruang) atau per unit AC.
    Pilih kelas dulu, lalu centang unit AC yang dicetak. Data dari CetakController::pilihPerawatan().
--}}
<x-layouts.app judul="Cetak Kartu Perawatan">
    <x-judul-halaman judul="Cetak Kartu Perawatan" :keterangan="$gedung->nama.' · Periode '.$jadwal->nama">
        <a href="{{ $kembali }}" class="tombol-garis">Kembali</a>
    </x-judul-halaman>

    @if ($ruangList->isEmpty())
        <x-kosong>Belum ada kartu perawatan di gedung ini pada periode tersebut.</x-kosong>
    @else
        <form method="GET" action="{{ route('perawatan.pilih-cetak', [$jadwal, $gedung]) }}" class="kartu mb-5 flex flex-wrap items-end gap-3">
            <div class="w-full max-w-md">
                <label for="ruang" class="label">Pilih kelas / ruang</label>
                <select id="ruang" name="ruang" class="isian" data-kirim-otomatis>
                    <option value="">— Pilih kelas —</option>
                    @foreach ($ruangList as $r)
                        <option value="{{ $r['ruang']->id }}" @selected($ruangDipilih?->id === $r['ruang']->id)>
                            {{ $r['ruang']->nama }}{{ $r['ruang']->lantai ? ' · '.$r['ruang']->lantai : '' }} ({{ $r['jumlah'] }} unit)
                        </option>
                    @endforeach
                </select>
            </div>
            <button class="tombol-garis">Tampilkan</button>
        </form>

        @if ($ruangDipilih)
            <form method="GET" action="{{ route('cetak.perawatan-gedung', [$jadwal, $gedung]) }}" target="_blank" class="kartu p-0" data-pilih-cetak>
                <input type="hidden" name="ruang" value="{{ $ruangDipilih->id }}">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-garis px-4 py-3">
                    <h2 class="font-bold">{{ $ruangDipilih->nama }} <span class="font-normal text-redup">· {{ $kartu->count() }} unit AC</span></h2>
                    <label class="flex min-h-11 items-center gap-2 text-sm font-semibold">
                        <input type="checkbox" class="size-5 accent-hijau" data-pilih-semua checked> Pilih semua
                    </label>
                </div>
                <ul class="divide-y divide-garis">
                    @foreach ($kartu as $k)
                        <li class="flex flex-wrap items-center gap-3 px-4 py-2">
                            <label class="flex min-h-11 min-w-0 grow cursor-pointer items-center gap-3">
                                <input type="checkbox" name="kartu[]" value="{{ $k->id }}" class="size-5 shrink-0 accent-hijau" data-pilih-item checked>
                                <span class="min-w-0">
                                    <span class="font-semibold">{{ $k->aset->kode_aset }}</span>
                                    <span class="text-redup">· {{ $k->aset->nama }} · {{ $k->nomor }}</span>
                                </span>
                            </label>
                            <x-status-kartu :status="$k->status" />
                            <a href="{{ route('cetak.kartu-perawatan', $k) }}" class="tautan text-sm" target="_blank" rel="noopener">Cetak unit ini</a>
                        </li>
                    @endforeach
                </ul>
                <div class="flex flex-wrap items-center gap-3 border-t border-garis px-4 py-3">
                    <button class="tombol">Cetak yang dipilih (PDF)</button>
                    <span class="text-sm text-redup" data-jumlah-pilih aria-live="polite"></span>
                    <x-galat untuk="kartu" />
                </div>
            </form>
        @else
            @error('kartu')
                <p class="mb-3 text-sm text-red-700" role="alert">{{ $message }}</p>
            @enderror
            <p class="text-redup">Pilih kelas untuk menampilkan unit AC yang kartunya dapat dicetak.</p>
        @endif
    @endif
</x-layouts.app>
