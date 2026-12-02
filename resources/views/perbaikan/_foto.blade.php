{{--
    Foto sebelum dan sesudah perbaikan, dikelompokkan per jenis dengan nama kegiatannya.
    Variabel: $laporan, $kartu (KartuPerbaikan dengan foto)
--}}
<div class="grid gap-5 sm:grid-cols-2">
    @foreach (\App\Models\FotoKegiatan::PERBAIKAN as $jenis => $bawaan)
        @php($daftar = $kartu->foto->where('jenis', $jenis)->values())
        <div>
            <h3 class="mb-2 font-semibold">
                {{ $bawaan }}
                @if ($kartu->namaKegiatan($jenis) !== $bawaan)
                    <span class="font-normal text-redup">· {{ $kartu->namaKegiatan($jenis) }}</span>
                @endif
            </h3>
            @if ($daftar->isEmpty())
                <p class="text-sm text-redup">Belum ada foto.</p>
            @else
                <div class="grid grid-cols-2 gap-3">
                    @foreach ($daftar as $f)
                        <a href="{{ route('perbaikan.foto', [$laporan, $f]) }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-xl border border-garis">
                            <img src="{{ route('perbaikan.foto', [$laporan, $f]) }}" alt="{{ $bawaan }} {{ $loop->iteration }}" class="aspect-[4/3] w-full object-cover" loading="lazy">
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    @endforeach
</div>
@php($riwayat = $kartu->foto->firstWhere('jenis', \App\Models\FotoKegiatan::KARTU_RIWAYAT))
@if ($riwayat)
    <div class="mt-5 max-w-sm">
        <h3 class="mb-2 font-semibold">Kartu riwayat</h3>
        <a href="{{ route('perbaikan.foto', [$laporan, $riwayat]) }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-xl border border-garis">
            <img src="{{ route('perbaikan.foto', [$laporan, $riwayat]) }}" alt="Foto kartu riwayat" class="aspect-[4/3] w-full object-cover" loading="lazy">
        </a>
    </div>
@endif
