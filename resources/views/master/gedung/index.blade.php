<x-layouts.app judul="Gedung">
    <x-judul-halaman judul="Data">
        <a href="{{ route('master.gedung.create') }}" class="tombol"><x-ikon nama="plus" /> Tambah gedung</a>
    </x-judul-halaman>
    @include('master._tab')
    <div class="kartu overflow-x-auto p-0">
        <table class="tabel">
            <thead><tr><th>Kode</th><th>Nama gedung</th><th>Kelompok rotasi</th><th>Gedung lab</th><th class="text-right">Ruang</th><th class="text-right">Aset</th><th></th></tr></thead>
            <tbody>
                @foreach ($gedung as $g)
                    <tr>
                        <td class="font-semibold">{{ $g->kode }}</td>
                        <td>{{ $g->nama }}@if ($g->unit)<span class="block text-sm text-redup">{{ $g->unit->nama }}</span>@endif</td>
                        <td>{{ $g->kelompokRotasi?->nama ?? '—' }}</td>
                        <td>{{ $g->is_lab ? 'Ya' : '—' }}</td>
                        <td class="text-right tabular-nums">{{ $g->ruang_count }}</td>
                        <td class="text-right tabular-nums">{{ $g->aset_count }}</td>
                        <td class="text-right"><a href="{{ route('master.gedung.edit', $g) }}" class="tautan">Ubah</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-layouts.app>
