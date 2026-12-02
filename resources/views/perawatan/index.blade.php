@php
    $bolehUbah = auth()->user()->punyaPeran('admin_upa');
    $sebelum = \Carbon\Carbon::create($tahun, $bulan)->subMonth();
    $sesudah = \Carbon\Carbon::create($tahun, $bulan)->addMonth();
    $totalAc = $rincian->sum('jumlah_ac');
@endphp
<x-layouts.app judul="Perawatan AC">
    <x-judul-halaman judul="Perawatan AC" :keterangan="'Periode '.$jadwal->nama.' · '.$jadwal->kelompokRotasi->nama">
        <a href="{{ route('perawatan.index', ['tahun' => $sebelum->year, 'bulan' => $sebelum->month]) }}" class="tombol-garis" aria-label="Bulan sebelumnya">‹ {{ $sebelum->translatedFormat('M Y') }}</a>
        <a href="{{ route('perawatan.index', ['tahun' => $sesudah->year, 'bulan' => $sesudah->month]) }}" class="tombol-garis" aria-label="Bulan berikutnya">{{ $sesudah->translatedFormat('M Y') }} ›</a>
        <a href="{{ route('perawatan.usulan') }}" class="tombol-garis">Usulan beban jadwal</a>
    </x-judul-halaman>

    <section class="mb-6 grid gap-3 sm:grid-cols-2" aria-label="Ringkasan periode">
        <div class="kartu">
            <p class="text-sm text-redup">Unit AC dijadwalkan</p>
            <p class="mt-1 text-3xl font-bold tabular-nums">{{ $totalAc }}</p>
            <p class="text-sm text-redup">{{ $rincian->count() }} gedung</p>
        </div>
        <div class="kartu">
            <x-progres :nilai="$rincian->sum('selesai')" :dari="$totalAc" label="Kartu selesai diisi" />
        </div>
    </section>

    <section class="mb-6" aria-labelledby="judul-vendor">
        <h2 id="judul-vendor" class="mb-3 text-lg font-bold">Realisasi per vendor</h2>
        @if ($perVendor->isEmpty())
            <x-kosong>Gedung belum dibagikan ke vendor untuk periode ini.</x-kosong>
        @else
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($perVendor as $v)
                    <div class="kartu">
                        <p class="font-semibold">{{ $v['vendor']->nama }}@if ($v['vendor']->khusus_lab) <span class="text-sm font-normal text-redup">(khusus lab)</span>@endif</p>
                        <p class="mb-2 text-sm text-redup">{{ $v['gedung'] }} gedung · {{ $v['jumlah_ac'] }} unit</p>
                        <x-progres :nilai="$v['dikerjakan']" :dari="$v['jumlah_ac']" label="Dikerjakan" />
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <section aria-labelledby="judul-gedung">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <h2 id="judul-gedung" class="text-lg font-bold">Pembagian per gedung</h2>
            @if ($bolehUbah)
                <form method="POST" action="{{ route('perawatan.bagi-otomatis', $jadwal) }}">
                    @csrf
                    <button class="tombol-garis">Bagi rata otomatis ke vendor</button>
                </form>
            @endif
        </div>

        <form method="POST" action="{{ route('perawatan.pembagian', $jadwal) }}">
            @csrf
            <div class="kartu overflow-x-auto p-0">
                <table class="tabel">
                    <thead><tr><th>Gedung</th><th class="text-right">Unit AC</th><th>Vendor</th><th>Cetak kartu</th></tr></thead>
                    <tbody>
                        @foreach ($rincian as $r)
                            <tr>
                                <td class="font-semibold">{{ $r['gedung']->nama }}@if ($r['gedung']->is_lab)<span class="block text-sm font-normal text-redup">Gedung lab/bengkel</span>@endif</td>
                                <td class="text-right tabular-nums">{{ $r['jumlah_ac'] }}</td>
                                <td>
                                    @if ($bolehUbah)
                                        <label class="sr-only" for="vendor-{{ $r['gedung']->id }}">Vendor untuk {{ $r['gedung']->nama }}</label>
                                        <select id="vendor-{{ $r['gedung']->id }}" name="vendor[{{ $r['gedung']->id }}]" class="isian min-h-10 min-w-44 py-1">
                                            <option value="">—</option>
                                            @foreach ($vendorList as $v)
                                                <option value="{{ $v->id }}" @selected($r['vendor']?->id === $v->id)>{{ $v->nama }}</option>
                                            @endforeach
                                        </select>
                                    @else
                                        {{ $r['vendor']?->nama ?? '—' }}
                                    @endif
                                </td>
                                <td>
                                    @if ($r['dikerjakan'])
                                        <a href="{{ route('perawatan.pilih-cetak', [$jadwal, $r['gedung']]) }}" class="tautan text-sm">Pilih kelas / AC</a>
                                    @else
                                        <span class="text-sm text-redup">Belum ada kartu</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($bolehUbah)
                <button class="tombol mt-4">Simpan pembagian vendor</button>
            @endif
        </form>
    </section>
</x-layouts.app>
