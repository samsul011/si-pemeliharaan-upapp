{{--
    Akun jurusan/unit: gedung milik jurusan dan progres perbaikan setiap unit di dalamnya.
    Data dari GedungJurusanController::index().
--}}
@php
    $tahapan = \App\Enums\StatusLaporan::cases();
    // Keterangan langkah berikutnya untuk setiap status laporan.
    $keterangan = function (\App\Models\LaporanKerusakan $l) {
        return match ($l->status) {
            \App\Enums\StatusLaporan::Dilaporkan => 'Menunggu persetujuan Wakil Direktur II.',
            \App\Enums\StatusLaporan::Disetujui => 'Disetujui, menunggu UPA menugaskan vendor.',
            \App\Enums\StatusLaporan::Dikerjakan => 'Dikerjakan '.($l->vendor?->nama ?? 'vendor')
                .($l->jadwal_mulai ? ', jadwal '.$l->jadwal_mulai->translatedFormat('l, j F Y H.i') : '')
                .'.',
            \App\Enums\StatusLaporan::Selesai => 'Selesai.',
        };
    };
@endphp
<x-layouts.app judul="Gedung">
    <x-judul-halaman judul="Gedung" :keterangan="auth()->user()->unit?->nama ? 'Progres perbaikan · '.auth()->user()->unit->nama : 'Progres perbaikan'">
        <a href="{{ route('laporan.create') }}" class="tombol"><x-ikon nama="plus" /> Buat laporan</a>
    </x-judul-halaman>

    @if ($gedungList->isEmpty())
        <x-kosong>Belum ada gedung untuk jurusan ini. Gedung milik jurusan diatur Admin UPA di Data › Gedung.</x-kosong>
    @else
        <section class="mb-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3" aria-label="Gedung jurusan">
            @foreach ($gedungList as $g)
                <a href="{{ route('gedung-jurusan', ['gedung_id' => $g->id]) }}"
                   class="kartu block transition hover:border-hijau {{ $gedung?->id === $g->id ? 'border-hijau ring-2 ring-mint' : '' }}"
                   @if ($gedung?->id === $g->id) aria-current="page" @endif>
                    <p class="font-semibold">{{ $g->nama }}</p>
                    <p class="text-sm text-redup">{{ $g->aset_count }} unit</p>
                    <p class="mt-2 flex flex-wrap gap-x-4 text-sm">
                        <span><span class="font-semibold tabular-nums {{ $g->jumlah_berjalan ? 'text-violet-800' : '' }}">{{ $g->jumlah_berjalan }}</span> sedang diperbaiki</span>
                        <span><span class="font-semibold tabular-nums">{{ $g->jumlah_selesai }}</span> selesai</span>
                    </p>
                </a>
            @endforeach
        </section>

        @if ($gedung)
            <section class="mb-8" aria-labelledby="judul-berjalan">
                <h2 id="judul-berjalan" class="mb-3 text-lg font-bold">Perbaikan berjalan di {{ $gedung->nama }} ({{ $berjalan->count() }})</h2>
                @forelse ($berjalan as $l)
                    <article class="kartu mb-3 p-4">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-bold">{{ $l->aset->nama }} <span class="font-normal text-redup">· {{ $l->aset->kode_aset }}</span></p>
                                <p class="text-sm text-redup">{{ $l->aset->ruang->nama }} · {{ $l->nomor }} · dilaporkan {{ $l->tanggal->translatedFormat('j F Y') }}</p>
                                <p class="mt-1">{{ $l->jenis_kerusakan }}</p>
                            </div>
                            <x-status-badge :status="$l->status" />
                        </div>

                        {{-- Tahap 1–4: Dilaporkan, Disetujui, Dikerjakan, Selesai --}}
                        <ol class="mt-3 grid grid-cols-4 gap-1" aria-label="Tahap perbaikan: {{ $l->status->urutan() }} dari {{ count($tahapan) }}">
                            @foreach ($tahapan as $tahap)
                                @php($lewat = $tahap->urutan() <= $l->status->urutan())
                                <li @if ($tahap === $l->status) aria-current="step" @endif>
                                    <span class="block h-2 rounded-full {{ $lewat ? 'bg-hijau' : 'bg-latar' }}"></span>
                                    <span class="mt-1 block truncate text-xs {{ $tahap === $l->status ? 'font-semibold text-teks' : 'text-redup' }}">{{ $tahap->label() }}</span>
                                </li>
                            @endforeach
                        </ol>

                        <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                            <p class="text-sm text-redup">{{ $keterangan($l) }}</p>
                            <a href="{{ route('laporan.show', $l) }}" class="tombol-garis min-h-10 px-3 text-sm">Lihat detail</a>
                        </div>
                    </article>
                @empty
                    <x-kosong>Tidak ada perbaikan yang sedang berjalan di gedung ini.</x-kosong>
                @endforelse
            </section>

            <section class="mb-8" aria-labelledby="judul-unit">
                <h2 id="judul-unit" class="mb-3 text-lg font-bold">Unit di {{ $gedung->nama }}</h2>
                @if ($unitPerRuang->isEmpty())
                    <x-kosong>Belum ada unit terdaftar di gedung ini.</x-kosong>
                @else
                    <div class="space-y-4">
                        @foreach ($unitPerRuang as $ruang => $daftar)
                            <div>
                                <p class="mb-1.5 text-sm font-semibold text-redup">{{ $ruang }}</p>
                                <div class="grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
                                    @foreach ($daftar as $a)
                                        @php($aktif = $aktifPerAset->get($a->id))
                                        <div class="flex items-center gap-3 rounded-xl border border-garis bg-white px-3 py-2">
                                            <div class="min-w-0 grow">
                                                <p class="font-semibold">{{ $a->nama }}</p>
                                                <p class="text-sm text-redup">{{ $a->kode_aset }}{{ $a->merek ? ' · '.$a->merek : '' }}</p>
                                            </div>
                                            @if ($aktif)
                                                <a href="{{ route('laporan.show', $aktif) }}" aria-label="Lihat laporan {{ $aktif->nomor }}"><x-status-badge :status="$aktif->status" /></a>
                                            @else
                                                <span class="text-sm text-redup">Normal</span>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section aria-labelledby="judul-selesai">
                <h2 id="judul-selesai" class="mb-3 text-lg font-bold">Perbaikan selesai terakhir</h2>
                @if ($selesai->isEmpty())
                    <x-kosong>Belum ada perbaikan yang selesai di gedung ini.</x-kosong>
                @else
                    <ul class="kartu divide-y divide-garis p-0">
                        @foreach ($selesai as $l)
                            <li class="flex flex-wrap items-center gap-3 px-4 py-3">
                                <div class="min-w-0 grow">
                                    <p class="font-semibold">{{ $l->aset->nama }} <span class="font-normal text-redup">· {{ $l->aset->kode_aset }} · {{ $l->aset->ruang->nama }}</span></p>
                                    <p class="text-sm text-redup">{{ $l->nomor }} · {{ $l->jenis_kerusakan }} · selesai {{ $l->selesai_at?->translatedFormat('j F Y') }}</p>
                                </div>
                                <a href="{{ route('laporan.show', $l) }}" class="tautan text-sm">Lihat detail</a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endif
    @endif
</x-layouts.app>
