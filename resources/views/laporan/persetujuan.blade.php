<x-layouts.app judul="Persetujuan">
    <x-judul-halaman judul="Persetujuan Laporan" />

    @if ($laporan->isEmpty())
        <x-kosong>Tidak ada laporan yang menunggu persetujuan.</x-kosong>
    @else
        <p class="mb-3 text-redup">{{ $laporan->count() }} laporan menunggu.</p>
        <ul class="grid gap-3 lg:grid-cols-2">
            @foreach ($laporan as $l)
                @component('laporan._kartu', ['l' => $l])
                    <div class="mt-3 flex flex-wrap gap-2 border-t border-garis pt-3">
                        <form method="POST" action="{{ route('laporan.setujui', $l) }}">
                            @csrf
                            <button class="tombol">Setujui</button>
                        </form>
                        <a href="{{ route('laporan.show', $l) }}" class="tombol-garis">Lihat detail</a>
                    </div>
                @endcomponent
            @endforeach
        </ul>
    @endif
</x-layouts.app>
