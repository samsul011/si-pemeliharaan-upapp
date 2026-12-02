<x-layouts.app :judul="$laporan->nomor">
    <x-judul-halaman :judul="'Laporan '.$laporan->nomor" :keterangan="'Laporan Kerusakan · '.config('upa.kode_formulir.laporan_kerusakan')">
        @if (auth()->user()->punyaPeran('wadir') && $laporan->status === \App\Enums\StatusLaporan::Dilaporkan)
            <form method="POST" action="{{ route('laporan.setujui', $laporan) }}">
                @csrf
                <button class="tombol">Setujui laporan</button>
            </form>
        @endif
        <a href="{{ route('cetak.laporan', $laporan) }}" class="tombol-garis" target="_blank" rel="noopener">Cetak formulir (PDF)</a>
        <a href="{{ route('laporan.index') }}" class="tombol-garis">Kembali ke daftar</a>
    </x-judul-halaman>

    <section class="mb-6" aria-label="Tahap laporan">
        <div class="mb-3 flex flex-wrap items-center gap-2">
            <x-status-badge :status="$laporan->status" />
        </div>
        <x-status-tracker :laporan="$laporan" :waktu="$waktu" />
    </section>

    <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-[3fr_2fr]">
        <div class="space-y-5">
        <section class="kartu" aria-labelledby="judul-isi">
            <h2 id="judul-isi" class="mb-3 text-lg font-bold">Isi laporan</h2>
            <dl class="grid gap-x-6 gap-y-3 sm:grid-cols-[180px_1fr]">
                <dt class="text-redup">Tanggal</dt><dd>{{ $laporan->tanggal->translatedFormat('l, j F Y') }}</dd>
                <dt class="text-redup">Nama alat / mesin</dt><dd class="font-semibold">{{ $laporan->aset->nama }}</dd>
                <dt class="text-redup">Kode alat</dt><dd>{{ $laporan->aset->kode_aset }}</dd>
                <dt class="text-redup">No. inventaris</dt><dd>{{ $laporan->aset->no_inventaris ?: '—' }}</dd>
                <dt class="text-redup">Lokasi</dt>
                <dd>{{ $laporan->aset->ruang->gedung->nama }} · {{ $laporan->aset->ruang->nama }}{{ $laporan->aset->ruang->lantai ? ' · '.$laporan->aset->ruang->lantai : '' }}</dd>
                <dt class="text-redup">Jurusan / unit</dt><dd>{{ $laporan->unit?->nama ?? '—' }}</dd>
                <dt class="text-redup">Pelapor</dt><dd>{{ $laporan->pelapor->name }}{{ $laporan->pelapor->jabatan ? ' ('.$laporan->pelapor->jabatan.')' : '' }}</dd>
                <dt class="text-redup">Tingkat kerusakan</dt><dd><x-tingkat-kerusakan :tingkat="$laporan->tingkat_kerusakan" /></dd>
                <dt class="text-redup">Jenis kerusakan</dt><dd class="whitespace-pre-line">{{ $laporan->jenis_kerusakan }}</dd>
                @if ($laporan->penyetuju)
                    <dt class="text-redup">Disahkan oleh</dt>
                    <dd>{{ $laporan->penyetuju->name }}, {{ $laporan->disetujui_at->translatedFormat('j F Y H.i') }}</dd>
                @endif
            </dl>
            @if ($laporan->foto)
                <div class="mt-4">
                    <p class="label">Foto kerusakan</p>
                    <a href="{{ route('laporan.foto', $laporan) }}" target="_blank" rel="noopener">
                        <img src="{{ route('laporan.foto', $laporan) }}" alt="Foto kerusakan {{ $laporan->aset->nama }}"
                             class="max-h-72 rounded-xl border border-garis object-contain">
                    </a>
                </div>
            @endif
        </section>

        @include('laporan._perbaikan')
        </div>

        <section class="kartu" aria-labelledby="judul-riwayat">
            <h2 id="judul-riwayat" class="mb-3 text-lg font-bold">Riwayat</h2>
            <ol class="space-y-4 border-l-2 border-garis pl-4">
                @foreach ($laporan->riwayatStatus as $r)
                    <li class="relative">
                        <span class="absolute top-1.5 -left-[23px] size-3 rounded-full bg-hijau ring-4 ring-white"></span>
                        <p class="font-semibold">{{ $r->status->label() }}</p>
                        <p class="text-sm text-redup">{{ $r->created_at->translatedFormat('j F Y, H.i') }} · {{ $r->user?->name ?? 'Sistem' }}</p>
                        @if ($r->catatan)
                            <p class="mt-1 text-sm">{{ $r->catatan }}</p>
                        @endif
                    </li>
                @endforeach
            </ol>
        </section>
    </div>
</x-layouts.app>
