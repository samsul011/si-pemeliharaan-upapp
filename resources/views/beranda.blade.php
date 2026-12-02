<x-layouts.app judul="Beranda">
    <div class="mb-6">
        <p class="text-redup">{{ now()->translatedFormat('l, j F Y') }}</p>
        <h1 class="mt-1 text-2xl font-bold md:text-3xl">Selamat datang, {{ $user->name }}</h1>
        @php($keterangan = array_filter([$user->jabatan, $user->unit?->nama, $user->vendor?->nama]))
        @if ($keterangan)
            <p class="mt-1 text-redup">{{ implode(' · ', $keterangan) }}</p>
        @endif
    </div>

    @if ($user->punyaPeran('pelapor'))
        <div class="mb-6 flex flex-wrap gap-2">
            <a href="{{ route('laporan.create') }}" class="tombol"><x-ikon nama="plus" /> Buat laporan kerusakan</a>
            <a href="{{ route('laporan.index') }}" class="tombol-garis">Lihat laporan saya</a>
            <a href="{{ route('gedung-jurusan') }}" class="tombol-garis"><x-ikon nama="gedung" /> Progres perbaikan gedung</a>
        </div>
    @elseif ($user->punyaPeran('wadir'))
        <div class="mb-6 flex flex-wrap items-center gap-2">
            <a href="{{ route('persetujuan.index') }}" class="tombol">
                <x-ikon nama="check" /> {{ $menungguPersetujuan }} laporan menunggu persetujuan
            </a>
            <a href="{{ route('laporan.create') }}" class="tombol-garis"><x-ikon nama="plus" /> Buat laporan kerusakan</a>
        </div>
    @endif

    @unless ($user->punyaPeran('vendor'))
    <section aria-labelledby="judul-ringkasan">
        <h2 id="judul-ringkasan" class="mb-3 text-lg font-bold">
            {{ $user->peran === \App\Enums\Peran::Pelapor ? 'Laporan Anda' : 'Laporan kerusakan' }}
        </h2>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
            @foreach ($ringkasan as $r)
                <a href="{{ route('laporan.index', ['status' => $r['status']->value]) }}" class="kartu block transition hover:border-hijau">
                    <p class="text-sm text-redup">{{ $r['label'] }}</p>
                    <p class="mt-1 text-3xl font-bold tabular-nums">{{ $r['jumlah'] }}</p>
                </a>
            @endforeach
        </div>
    </section>
    @endunless

    @if ($perawatan)
        <section class="kartu {{ $user->punyaPeran('vendor') ? '' : 'mt-6' }}" aria-labelledby="judul-perawatan">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h2 id="judul-perawatan" class="text-lg font-bold">Perawatan AC {{ $perawatan['jadwal']->nama }}</h2>
                    <p class="text-redup">{{ $perawatan['jadwal']->kelompokRotasi->nama }} · {{ $perawatan['gedung'] }} gedung · {{ $perawatan['jumlah_ac'] }} unit AC</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ $perawatan['tautan'] }}" class="tombol-garis">Buka perawatan AC</a>
                </div>
            </div>
            @if ($perawatan['jumlah_ac'] > 0)
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <x-progres :nilai="$perawatan['selesai']" :dari="$perawatan['jumlah_ac']" label="Kartu selesai" />
                </div>
            @else
                <p class="mt-3 text-redup">Belum ada gedung yang dibagikan{{ auth()->user()->punyaPeran('vendor') ? ' ke vendor Anda' : '' }} bulan ini.</p>
            @endif
        </section>
    @endif

    @if ($perbaikan)
        <section class="kartu mt-6" aria-labelledby="judul-perbaikan">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h2 id="judul-perbaikan" class="text-lg font-bold">Perbaikan AC</h2>
                    <p class="text-redup">{{ $perbaikan['jumlah'] }} pekerjaan · {{ $perbaikan['berjalan'] }} sedang berjalan · {{ $perbaikan['selesai'] }} selesai</p>
                </div>
                <a href="{{ route('pekerjaan.index') }}" class="tombol-garis">Buka pekerjaan</a>
            </div>
            @if ($perbaikan['jumlah'] > 0)
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <x-progres :nilai="$perbaikan['selesai']" :dari="$perbaikan['jumlah']" label="Kartu selesai" />
                </div>
            @else
                <p class="mt-3 text-redup">Belum ada pekerjaan perbaikan yang ditugaskan ke vendor Anda.</p>
            @endif
        </section>
    @endif
</x-layouts.app>
