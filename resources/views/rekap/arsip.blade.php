{{--
    Rekap › Kartu Perawatan AC / Kartu Perbaikan: arsip kartu hasil yang sudah selesai.
    Saring tahun, bulan, gedung (bisa diketik), lalu kelas; centang kartu lalu cetak (paling banyak $maksCetak sekali cetak).
    Data dari ArsipKartuController::index().
--}}
@php
    $perawatan = $jenis === 'perawatan';
    $namaBulan = fn (int $b) => \Carbon\Carbon::create(null, $b)->translatedFormat('F');
    $cetakTerpilih = route($perawatan ? 'rekap.kartu.cetak-perawatan' : 'rekap.kartu.cetak-perbaikan');
@endphp
<x-layouts.app :judul="$judul">
    <x-judul-halaman :judul="$judul" keterangan="Arsip kartu hasil yang sudah selesai. Pilih gedung dan kelas, lalu cetak ulang kartunya." />

    @include('rekap._tab')

    {{-- Saringan: tahun, bulan, gedung, lalu kelas (setelah gedung dipilih) --}}
    <form method="GET" action="{{ route('rekap.kartu', $jenis) }}" class="kartu mb-5 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-[165px_170px_1fr_1fr_auto] lg:items-end">
        <div>
            <label for="tahun" class="label">Tahun</label>
            <select id="tahun" name="tahun" class="isian" data-kirim-otomatis>
                <option value="">Semua tahun</option>
                @foreach ($pilihanTahun as $t)
                    <option value="{{ $t }}" @selected($tahun === $t)>{{ $t }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="bulan" class="label">Bulan {{ $perawatan ? 'perawatan' : 'selesai' }}</label>
            <select id="bulan" name="bulan" class="isian" data-kirim-otomatis>
                <option value="">Semua bulan</option>
                @foreach (range(1, 12) as $b)
                    <option value="{{ $b }}" @selected($bulan === $b)>{{ $namaBulan($b) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="gedung_id" class="label">Gedung</label>
            <select id="gedung_id" name="gedung_id" class="isian" data-kirim-otomatis data-kosongkan="ruang_id">
                <option value="">Semua gedung</option>
                @foreach ($gedungList as $g)
                    <option value="{{ $g->id }}" @selected($gedung?->id === $g->id)>{{ $g->nama }} ({{ $g->jumlah_kartu }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="ruang_id" class="label">Kelas / ruang</label>
            @if ($gedung)
                <select id="ruang_id" name="ruang_id" class="isian" data-kirim-otomatis>
                    <option value="">Semua kelas di gedung ini</option>
                    @foreach ($ruangList as $r)
                        <option value="{{ $r->id }}" @selected($ruang?->id === $r->id)>{{ $r->nama }}{{ $r->lantai ? ' · '.$r->lantai : '' }} ({{ $r->jumlah_kartu }})</option>
                    @endforeach
                </select>
            @else
                <select id="ruang_id" name="ruang_id" class="isian" disabled>
                    <option value="">Pilih gedung dulu</option>
                </select>
            @endif
        </div>
        <button class="tombol-garis">Tampilkan</button>
        @if ($gedungTakDitemukan)
            <p class="text-sm text-red-700 sm:col-span-2 lg:col-span-5" role="alert">
                Gedung "{{ $gedungTakDitemukan }}" tidak ditemukan. Pilih gedung dari daftar.
            </p>
        @elseif ($gedung)
            <p class="text-sm sm:col-span-2 lg:col-span-5">
                <a href="{{ route('rekap.kartu', [$jenis, 'tahun' => $tahun, 'bulan' => $bulan]) }}" class="tautan">Tampilkan semua gedung</a>
            </p>
        @endif
    </form>

    @if ($kartu->isEmpty())
        <x-kosong>Belum ada kartu {{ $perawatan ? 'perawatan' : 'perbaikan' }} yang selesai untuk pilihan ini.</x-kosong>
    @else
        <form method="GET" action="{{ $cetakTerpilih }}" target="_blank" class="kartu p-0" data-pilih-cetak data-satuan="kartu" data-maks="{{ $maksCetak }}">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-garis px-4 py-3">
                <p class="font-semibold">
                    {{ $kartu->total() }} kartu selesai
                    <span class="font-normal text-redup">
                        · {{ $ruang?->nama ?? $gedung?->nama ?? 'semua gedung' }}
                        · {{ $bulan ? $namaBulan($bulan).' ' : '' }}{{ $tahun ?? 'semua tahun' }}
                    </span>
                </p>
                <label class="flex min-h-11 items-center gap-2 text-sm font-semibold">
                    <input type="checkbox" class="size-5 accent-hijau" data-pilih-semua> Pilih semua di halaman ini
                </label>
            </div>
            <div class="overflow-x-auto">
                <table class="tabel">
                    <thead>
                        <tr>
                            <th class="w-10"><span class="sr-only">Pilih</span></th>
                            <th>{{ $perawatan ? 'No. kartu' : 'No. laporan' }}</th>
                            <th>{{ $perawatan ? 'Periode' : 'Selesai' }}</th>
                            <th>Unit</th>
                            <th>Kelas / ruang</th>
                            @unless ($gedung)<th>Gedung</th>@endunless
                            @unless ($perawatan)<th>Kerusakan</th>@endunless
                            <th>Vendor</th>
                            <th class="text-right">Biaya</th>
                            <th><span class="sr-only">Cetak</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($kartu as $k)
                            @php($biaya = $perawatan ? $k->total_biaya : $k->kartuPerbaikan?->total_biaya)
                            <tr>
                                <td>
                                    <input type="checkbox" name="kartu[]" value="{{ $k->id }}" class="size-5 accent-hijau" data-pilih-item
                                           aria-label="Pilih {{ $k->nomor }}">
                                </td>
                                <td class="whitespace-nowrap font-semibold">
                                    <a href="{{ $perawatan ? route('perawatan.kartu', $k) : route('laporan.show', $k) }}" class="tautan">{{ $k->nomor }}</a>
                                </td>
                                <td class="whitespace-nowrap">{{ $perawatan ? $k->jadwalPerawatan->nama : $k->selesai_at?->translatedFormat('j M Y') }}</td>
                                <td><span class="font-semibold">{{ $k->aset->kode_aset }}</span> <span class="text-redup">· {{ $k->aset->nama }}</span></td>
                                <td>{{ $k->aset->ruang->nama }}</td>
                                @unless ($gedung)<td>{{ $k->aset->ruang->gedung->nama }}</td>@endunless
                                @unless ($perawatan)<td class="max-w-56 truncate" title="{{ $k->jenis_kerusakan }}">{{ $k->jenis_kerusakan }}</td>@endunless
                                <td>{{ $k->vendor?->nama ?? '—' }}</td>
                                <td class="whitespace-nowrap text-right"><x-rupiah :nilai="$biaya ?? 0" /></td>
                                <td>
                                    <a href="{{ $perawatan ? route('cetak.kartu-perawatan', $k) : route('cetak.laporan', $k) }}" class="tautan whitespace-nowrap text-sm" target="_blank" rel="noopener">Cetak</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="flex flex-wrap items-center gap-3 border-t border-garis px-4 py-3">
                <button class="tombol">Cetak yang dipilih (PDF)</button>
                <span class="text-sm text-redup" data-jumlah-pilih aria-live="polite"></span>
                <x-galat untuk="kartu" />
            </div>
        </form>
        <div class="mt-5">{{ $kartu->links() }}</div>
    @endif
</x-layouts.app>
