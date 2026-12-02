<x-layouts.app judul="Rekap">
    @php($periodeQuery = ['tahun' => $r['tahun'], 'bulan' => $r['bulan'] ?? 0])
    <x-judul-halaman judul="Rekap Kegiatan dan Biaya" :keterangan="'Periode '.$r['periode']">
        <a href="{{ route('rekap.pdf', $periodeQuery) }}" class="tombol" target="_blank" rel="noopener">Cetak PDF</a>
        <a href="{{ route('rekap.excel', $periodeQuery) }}" class="tombol-garis">Unduh Excel</a>
    </x-judul-halaman>

    @include('rekap._tab')

    {{-- Pilihan periode --}}
    <form method="GET" class="kartu mb-6 grid gap-3 p-4 sm:grid-cols-[160px_220px_auto] sm:items-end">
        <div>
            <label for="tahun" class="label">Tahun</label>
            <select id="tahun" name="tahun" class="isian">
                @foreach ($pilihanTahun as $t)
                    <option value="{{ $t }}" @selected($r['tahun'] === $t)>{{ $t }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="bulan" class="label">Bulan</label>
            <select id="bulan" name="bulan" class="isian">
                <option value="0" @selected($r['bulan'] === null)>Setahun penuh</option>
                @foreach (range(1, 12) as $b)
                    <option value="{{ $b }}" @selected($r['bulan'] === $b)>{{ \Carbon\Carbon::create(null, $b)->translatedFormat('F') }}</option>
                @endforeach
            </select>
        </div>
        <button class="tombol sm:w-auto">Tampilkan</button>
    </form>

    @php($p = $r['perbaikan'])
    @php($q = $r['perawatan'])

    {{-- Angka utama --}}
    <section class="mb-8 grid grid-cols-2 gap-3 lg:grid-cols-4" aria-label="Ringkasan">
        <div class="kartu">
            <p class="text-sm text-redup">Laporan masuk</p>
            <p class="mt-1 text-3xl font-bold tabular-nums">{{ $p['masuk'] }}</p>
        </div>
        <div class="kartu">
            <p class="text-sm text-redup">Perbaikan selesai</p>
            <p class="mt-1 text-3xl font-bold tabular-nums">{{ $p['selesai'] }}</p>
            <p class="mt-1 text-sm text-redup">{{ $p['rata_teks'] }}</p>
        </div>
        <div class="kartu col-span-2 lg:col-span-1">
            <p class="text-sm text-redup">Perawatan AC selesai</p>
            <p class="mt-1 text-3xl font-bold tabular-nums">{{ $q['selesai'] }}</p>
            <p class="mt-1 text-sm text-redup">dari target {{ $q['target'] }} unit</p>
        </div>
        <div class="kartu col-span-2 border-hijau bg-muda/40 lg:col-span-1">
            <p class="text-sm text-redup">Total biaya</p>
            <p class="mt-1 text-2xl font-bold"><x-rupiah :nilai="$r['total_biaya']" /></p>
            <p class="mt-1 text-sm text-redup">Perbaikan <x-rupiah :nilai="$p['biaya']" /> · Perawatan <x-rupiah :nilai="$q['biaya']" /></p>
        </div>
    </section>

    {{-- Perbaikan --}}
    <section class="mb-8" aria-labelledby="judul-perbaikan">
        <h2 id="judul-perbaikan" class="mb-3 text-lg font-bold">Perbaikan</h2>
        <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-[1fr_2fr]">
            <div class="kartu">
                <h3 class="mb-2 font-semibold">Histori laporan</h3>
                <dl class="space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <dt><span class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-sm font-semibold text-amber-900 ring-1 ring-inset ring-amber-300">Laporan</span></dt>
                        <dd class="font-semibold tabular-nums">{{ $p['masuk'] }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt><x-status-badge :status="\App\Enums\StatusLaporan::Selesai" /></dt>
                        <dd class="font-semibold tabular-nums">{{ $p['selesai'] }}</dd>
                    </div>
                </dl>
            </div>

            <div class="space-y-5">
                <div class="kartu overflow-x-auto p-0">
                    <table class="tabel">
                        <caption class="px-4 pt-3 text-left font-semibold">Per vendor</caption>
                        <thead><tr><th>Vendor</th><th class="text-right">Selesai</th><th class="text-right">Biaya</th></tr></thead>
                        <tbody>
                            @forelse ($p['per_vendor'] as $v)
                                <tr><td>{{ $v['nama'] }}</td><td class="text-right tabular-nums">{{ $v['selesai'] }}</td><td class="text-right"><x-rupiah :nilai="$v['biaya']" /></td></tr>
                            @empty
                                <tr><td colspan="3" class="text-redup">Belum ada perbaikan selesai pada periode ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="kartu overflow-x-auto p-0">
                    <table class="tabel">
                        <caption class="px-4 pt-3 text-left font-semibold">Per jurusan / unit</caption>
                        <thead><tr><th>Jurusan / unit</th><th class="text-right">Masuk</th><th class="text-right">Selesai</th><th class="text-right">Biaya</th></tr></thead>
                        <tbody>
                            @forelse ($p['per_unit'] as $u)
                                <tr><td>{{ $u['nama'] }}</td><td class="text-right tabular-nums">{{ $u['masuk'] }}</td><td class="text-right tabular-nums">{{ $u['selesai'] }}</td><td class="text-right"><x-rupiah :nilai="$u['biaya']" /></td></tr>
                            @empty
                                <tr><td colspan="4" class="text-redup">Belum ada laporan pada periode ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    {{-- Perawatan --}}
    <section aria-labelledby="judul-perawatan">
        <h2 id="judul-perawatan" class="mb-3 text-lg font-bold">Perawatan AC</h2>
        <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-[3fr_2fr]">
            <div class="kartu overflow-x-auto p-0">
                <table class="tabel">
                    <caption class="px-4 pt-3 text-left font-semibold">Per bulan</caption>
                    <thead><tr><th>Bulan</th><th class="min-w-36">Selesai / target</th><th class="text-right">Biaya</th></tr></thead>
                    <tbody>
                        @foreach ($q['per_bulan'] as $b)
                            <tr>
                                <td><span class="font-semibold">{{ $b['nama'] }}</span><span class="block text-sm text-redup">{{ $b['kelompok'] }}</span></td>
                                <td>
                                    <x-progres :nilai="$b['selesai']" :dari="$b['target']" />
                                    @if ($b['dikirim'] > $b['selesai'])
                                        <p class="mt-1 text-sm text-redup">{{ $b['dikirim'] - $b['selesai'] }} kartu belum selesai</p>
                                    @endif
                                </td>
                                <td class="text-right"><x-rupiah :nilai="$b['biaya']" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="kartu overflow-x-auto p-0">
                <table class="tabel">
                    <caption class="px-4 pt-3 text-left font-semibold">Per vendor</caption>
                    <thead><tr><th>Vendor</th><th class="text-right">Selesai</th><th class="text-right">Biaya</th></tr></thead>
                    <tbody>
                        @forelse ($q['per_vendor'] as $v)
                            <tr>
                                <td>{{ $v['nama'] }}@if ($v['dikirim'] > $v['selesai'])<span class="block text-sm text-redup">{{ $v['dikirim'] - $v['selesai'] }} kartu belum selesai</span>@endif</td>
                                <td class="text-right tabular-nums">{{ $v['selesai'] }}</td>
                                <td class="text-right"><x-rupiah :nilai="$v['biaya']" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-redup">Belum ada kartu perawatan pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</x-layouts.app>
