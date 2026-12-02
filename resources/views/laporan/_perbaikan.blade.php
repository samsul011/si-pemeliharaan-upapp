{{-- Penugasan vendor dan Kartu Laporan Hasil Perbaikan --}}
@if (auth()->user()->punyaPeran('admin_upa') && $laporan->status === \App\Enums\StatusLaporan::Disetujui)
    <section class="kartu border-hijau/40 bg-muda/50">
        <p class="font-semibold">Laporan ini menunggu penugasan vendor.</p>
        <a href="{{ route('antrean.index') }}" class="tombol mt-3">Buka antrean perbaikan</a>
    </section>
@endif

@php
    $dikerjakan = $laporan->status === \App\Enums\StatusLaporan::Dikerjakan;
    $vendorBolehFoto = auth()->user()->punyaPeran('vendor') && $dikerjakan && (! $kartu || $kartu->status->bolehUbahFoto());
@endphp

@if ($laporan->vendor)
    <section class="kartu" aria-labelledby="judul-penugasan">
        <h2 id="judul-penugasan" class="mb-3 text-lg font-bold">Penugasan</h2>
        <dl class="grid gap-x-6 gap-y-2 sm:grid-cols-[180px_1fr]">
            <dt class="text-redup">Vendor</dt><dd class="font-semibold">{{ $laporan->vendor->nama }}</dd>
            <dt class="text-redup">Jadwal</dt>
            <dd>{{ $laporan->jadwal_mulai?->translatedFormat('l, j F Y H.i') }}–{{ $laporan->jadwal_selesai?->format('H.i') }}</dd>
        </dl>
        @if ($vendorBolehFoto)
            <a href="{{ route('kartu.edit', $laporan) }}" class="tombol mt-4">Isi kartu hasil perbaikan</a>
        @endif
    </section>
@endif

@if ($kartu)
    <section class="kartu" aria-labelledby="judul-kartu">
        <div class="mb-3 flex flex-wrap items-start justify-between gap-2">
            <div>
                <h2 id="judul-kartu" class="text-lg font-bold">Kartu Laporan Hasil Perbaikan</h2>
                <p class="text-sm text-redup">
                    {{ config('upa.kode_formulir.kartu_perbaikan') }}
                    @if ($kartu->sudahDiisi())
                        · dikirim {{ $kartu->dikirim_at?->translatedFormat('j F Y H.i') }}{{ $kartu->putaran > 1 ? ' · kiriman ke-'.$kartu->putaran : '' }}
                    @endif
                </p>
            </div>
            <x-status-kartu :status="$kartu->status" />
        </div>

        @if ($kartu->status === \App\Enums\StatusKartu::Dikembalikan && $kartu->catatan_kembali)
            <p class="mb-3 rounded-xl border border-orange-300 bg-orange-50 px-3 py-2 text-sm text-orange-900">
                <span class="font-semibold">Dikembalikan:</span> {{ $kartu->catatan_kembali }}
            </p>
        @endif

        @include('perbaikan._foto')

        @if ($kartu->sudahDiisi())
            <dl class="mt-5 grid gap-x-6 gap-y-2 border-t border-garis pt-4 sm:grid-cols-[180px_1fr]">
                <dt class="text-redup">Uraian pekerjaan</dt><dd class="whitespace-pre-line">{{ $kartu->uraian_pekerjaan }}</dd>
                <dt class="text-redup">Teknisi pelaksana</dt><dd>{{ $kartu->nama_teknisi }} ({{ $laporan->vendor?->nama }})</dd>
                <dt class="text-redup">Tanggal pengerjaan</dt><dd>{{ $kartu->tanggal_pengerjaan->translatedFormat('j F Y') }}</dd>
            </dl>
            <div class="mt-4 overflow-x-auto">
                <table class="tabel">
                    <thead><tr><th>Material / suku cadang</th><th>No. inventaris / kode</th><th class="text-right">Harga</th></tr></thead>
                    <tbody>
                        @forelse ($kartu->material as $m)
                            <tr><td>{{ $m->nama }}</td><td>{{ $m->kode ?: '—' }}</td><td class="text-right"><x-rupiah :nilai="$m->harga" /></td></tr>
                        @empty
                            <tr><td colspan="3" class="text-redup">Tanpa material.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot><tr><td colspan="2" class="font-bold">Total biaya</td><td class="text-right font-bold"><x-rupiah :nilai="$kartu->total_biaya" /></td></tr></tfoot>
                </table>
            </div>
        @else
            <p class="mt-4 border-t border-garis pt-4 text-redup">Kartu akan diisi vendor setelah pekerjaan selesai.</p>
        @endif
    </section>
@endif
