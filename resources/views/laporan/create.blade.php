<x-layouts.app judul="Buat Laporan">
    <x-judul-halaman judul="Buat Laporan Kerusakan"
        :keterangan="'Laporan Kerusakan · '.config('upa.kode_formulir.laporan_kerusakan')" />

    {{-- Langkah 1: pilih gedung --}}
    <form method="GET" action="{{ route('laporan.create') }}" class="kartu mb-5 grid gap-3 sm:grid-cols-[1fr_1fr_auto]">
        <div>
            <label for="gedung_id" class="label">1. Gedung tempat alat berada</label>
            <select id="gedung_id" name="gedung_id" class="isian" required>
                <option value="">Pilih gedung</option>
                @foreach ($gedungList as $g)
                    <option value="{{ $g->id }}" @selected($gedung?->id === $g->id)>{{ $g->nama }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="q" class="label">Cari ruang atau kode alat <span class="font-normal text-redup">(opsional)</span></label>
            <input id="q" name="q" value="{{ $cari }}" class="isian" placeholder="mis. Kelas I atau AC-TIL-002">
        </div>
        <div class="flex items-end">
            <button class="tombol w-full sm:w-auto">Tampilkan alat</button>
        </div>
    </form>

    @if ($gedung)
        <form method="POST" action="{{ route('laporan.store') }}" enctype="multipart/form-data" class="space-y-5" novalidate>
            @csrf
            <input type="hidden" name="gedung_id" value="{{ $gedung->id }}">

            {{-- Langkah 2: pilih alat --}}
            <fieldset class="kartu">
                <legend class="sr-only">Alat yang rusak</legend>
                <p class="label text-base">2. Pilih alat yang rusak di {{ $gedung->nama }}</p>
                <x-galat untuk="pilihan_aset" />

                @if ($asetPerRuang->isEmpty())
                    <p class="mt-2 text-redup">
                        {{ $cari !== '' ? 'Tidak ada alat yang cocok dengan pencarian.' : 'Belum ada alat terdaftar di gedung ini.' }}
                        Gunakan pilihan "Alat belum terdaftar" di bawah.
                    </p>
                @else
                    <div class="mt-3 max-h-[28rem] space-y-4 overflow-y-auto pr-1">
                        @foreach ($asetPerRuang as $ruang => $daftar)
                            <div>
                                <p class="mb-1.5 text-sm font-semibold text-redup">{{ $ruang }}</p>
                                <div class="grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
                                    @foreach ($daftar as $a)
                                        <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-xl border border-garis px-3 py-2 has-[:checked]:border-hijau has-[:checked]:bg-muda">
                                            <input type="radio" name="pilihan_aset" value="{{ $a->id }}" class="size-5 accent-hijau"
                                                   @checked(old('pilihan_aset') == $a->id)>
                                            <span class="min-w-0">
                                                <span class="block font-semibold">{{ $a->nama }}</span>
                                                <span class="block text-sm text-redup">{{ $a->kode_aset }}{{ $a->merek ? ' · '.$a->merek : '' }}</span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <details class="mt-4 rounded-xl border border-dashed border-garis p-3" @if (old('pilihan_aset') === 'baru') open @endif>
                    <summary class="cursor-pointer font-semibold">Alat belum terdaftar?</summary>
                    <label class="mt-3 flex min-h-11 items-center gap-3">
                        <input type="radio" name="pilihan_aset" value="baru" class="size-5 accent-hijau" @checked(old('pilihan_aset') === 'baru')>
                        Laporkan alat yang belum ada di daftar
                    </label>
                    <div class="mt-2 grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="baru_nama" class="label">Nama alat / mesin</label>
                            <input id="baru_nama" name="baru_nama" value="{{ old('baru_nama') }}" class="isian" placeholder="mis. Mesin Bubut">
                            <x-galat untuk="baru_nama" />
                        </div>
                        <div>
                            <label for="baru_ruang" class="label">Nama ruang</label>
                            <input id="baru_ruang" name="baru_ruang" value="{{ old('baru_ruang') }}" class="isian" placeholder="mis. Bengkel Mesin 1">
                            <x-galat untuk="baru_ruang" />
                        </div>
                        <div>
                            <label for="baru_lantai" class="label">Lantai <span class="font-normal text-redup">(opsional)</span></label>
                            <input id="baru_lantai" name="baru_lantai" value="{{ old('baru_lantai') }}" class="isian" placeholder="mis. Lantai 1">
                        </div>
                    </div>
                </details>
            </fieldset>

            {{-- Langkah 3: isi kerusakan --}}
            <fieldset class="kartu space-y-4">
                <legend class="sr-only">Kerusakan</legend>
                <p class="label text-base">3. Keterangan kerusakan</p>

                <div>
                    <p class="label">Tingkat kerusakan</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach (\App\Enums\TingkatKerusakan::cases() as $t)
                            <label class="flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border border-garis px-4 has-[:checked]:border-hijau has-[:checked]:bg-muda">
                                <input type="radio" name="tingkat_kerusakan" value="{{ $t->value }}" class="size-5 accent-hijau"
                                       @checked(old('tingkat_kerusakan') === $t->value)>
                                {{ $t->label() }}
                            </label>
                        @endforeach
                    </div>
                    <x-galat untuk="tingkat_kerusakan" />
                </div>

                <div>
                    <label for="jenis_kerusakan" class="label">Jenis kerusakan</label>
                    <textarea id="jenis_kerusakan" name="jenis_kerusakan" rows="4" class="isian py-2"
                              placeholder="Jelaskan kerusakannya, mis. AC menyala tetapi tidak dingin dan meneteskan air.">{{ old('jenis_kerusakan') }}</textarea>
                    <x-galat untuk="jenis_kerusakan" />
                </div>

                <div>
                    <p class="label">Foto kerusakan <span class="font-normal text-redup">(opsional, maks. 4 MB)</span></p>
                    <div class="mb-2 grid max-w-xs aspect-[4/3] place-items-center overflow-hidden rounded-xl border border-dashed border-garis bg-latar">
                        <img id="pratinjau-foto" alt="Pratinjau foto kerusakan" class="hidden size-full object-cover">
                        <span data-kosong="foto" class="px-3 text-center text-sm text-redup">Belum ada foto</span>
                    </div>
                    {{-- data-kompres: foto diperkecil di perangkat sebelum dikirim (lihat resources/js/app.js). --}}
                    <div class="max-w-xs">
                    <div class="grid grid-cols-2 gap-2">
                    <label class="tombol-garis cursor-pointer has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-hijau">
                        <svg aria-hidden="true" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/></svg>
                        Kamera
                        <input type="file" accept="image/*" capture="environment" class="sr-only" data-ke="foto" aria-label="Ambil foto dengan kamera">
                    </label>
                    <label class="tombol-garis cursor-pointer has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-hijau">
                        <svg aria-hidden="true" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-5-5L5 21"/></svg>
                        Galeri
                        <input id="foto" name="foto" type="file" accept="image/*" class="sr-only" aria-label="Pilih foto kerusakan dari galeri"
                               data-kompres data-pratinjau="pratinjau-foto">
                    </label>
                </div>
                    <button type="button" class="mt-1 hidden min-h-11 text-sm font-semibold text-red-700" data-batal-pilihan="foto">Hapus foto ini</button>
                    </div>
                    <p class="mt-1 hidden text-sm text-red-700" data-galat-foto="foto" role="alert"></p>
                    <x-galat untuk="foto" />
                </div>
            </fieldset>

            <div class="flex flex-wrap gap-2">
                <button class="tombol">Kirim laporan</button>
                <a href="{{ route('laporan.create') }}" class="tombol-garis">Ganti gedung</a>
            </div>
        </form>
    @endif
</x-layouts.app>
