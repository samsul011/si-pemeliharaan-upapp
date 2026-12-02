<x-layouts.app judul="Pengguna">
    <x-judul-halaman judul="Data">
        <a href="{{ route('master.pengguna.create') }}" class="tombol"><x-ikon nama="plus" /> Tambah pengguna</a>
    </x-judul-halaman>
    @include('master._tab')
    <div class="kartu overflow-x-auto p-0">
        <table class="tabel">
            <thead><tr><th>Nama</th><th>Nama pengguna</th><th>Kata sandi</th><th>Peran</th><th>Jurusan/unit atau vendor</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @foreach ($pengguna as $p)
                    <tr>
                        <td class="font-semibold">{{ $p->name }}@if ($p->jabatan)<span class="block text-sm font-normal text-redup">{{ $p->jabatan }}</span>@endif</td>
                        <td>{{ $p->username }}</td>
                        <td class="font-mono text-sm">{{ $p->kata_sandi_terlihat ?? '—' }}</td>
                        <td>{{ $p->peran->label() }}</td>
                        <td>{{ $p->vendor?->nama ?? $p->unit?->nama ?? '—' }}</td>
                        <td>
                            @if (! $p->aktif)
                                Nonaktif
                            @elseif ($p->vendor && ! $p->vendor->kontrakBerlaku())
                                <span class="font-semibold text-red-800">Terkunci</span><span class="block text-xs text-redup">{{ $p->vendor->statusKontrak() === 'Belum mulai' ? 'Kontrak belum mulai' : ($p->vendor->aktif ? 'Kontrak berakhir' : 'Vendor nonaktif') }}</span>
                            @else
                                Aktif
                            @endif
                        </td>
                        <td class="text-right"><a href="{{ route('master.pengguna.edit', $p) }}" class="tautan">Ubah</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-layouts.app>
