<x-layouts.app judul="Perawatan AC">
    <x-judul-halaman judul="Perawatan AC" :keterangan="'Periode '.$jadwal->nama.' · '.$jadwal->kelompokRotasi->nama" />

    @if ($gedungList->isEmpty())
        <x-kosong>Belum ada gedung yang dibagikan ke vendor Anda untuk bulan ini.</x-kosong>
    @else
        <section class="mb-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3" aria-label="Gedung yang dirawat">
            @foreach ($gedungList as $g)
                @php($r = $rincian->get($g->id))
                <a href="{{ route('perawatan.vendor', ['gedung_id' => $g->id]) }}"
                   class="kartu block transition hover:border-hijau {{ $gedung?->id === $g->id ? 'border-hijau ring-2 ring-mint' : '' }}"
                   @if ($gedung?->id === $g->id) aria-current="page" @endif>
                    <p class="font-semibold">{{ $g->nama }}</p>
                    <x-progres class="mt-2" :nilai="$r['dikerjakan'] ?? 0" :dari="$r['jumlah_ac'] ?? 0" label="Foto terkirim" />
                </a>
            @endforeach
        </section>

        @if ($gedung)
            <section aria-labelledby="judul-unit">
                <h2 id="judul-unit" class="mb-3 text-lg font-bold">Unit AC di {{ $gedung->nama }}</h2>
                <div class="space-y-4">
                    @foreach ($unitPerRuang as $ruang => $daftar)
                        <div>
                            <p class="mb-1.5 text-sm font-semibold text-redup">{{ $ruang }}</p>
                            <div class="grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
                                @foreach ($daftar as $a)
                                    @php($k = $kartu->get($a->id))
                                    <div class="flex items-center gap-3 rounded-xl border border-garis bg-white px-3 py-2">
                                        <div class="min-w-0 grow">
                                            <p class="font-semibold">{{ $a->nama }}</p>
                                            <p class="text-sm text-redup">{{ $a->kode_aset }}{{ $a->merek ? ' · '.$a->merek : '' }}</p>
                                        </div>
                                        @if (! $k || $k->status->bolehUbahFoto())
                                            <a href="{{ route('perawatan.vendor.kartu', $a) }}" class="tombol min-h-10 px-3 text-sm">Isi kartu</a>
                                        @else
                                            <a href="{{ route('perawatan.kartu', $k) }}"><x-status-kartu :status="$k->status" /></a>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    @endif
</x-layouts.app>
