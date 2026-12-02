<x-layouts.app judul="Vendor">
    <x-judul-halaman judul="Data">
        <a href="{{ route('master.vendor.create') }}" class="tombol"><x-ikon nama="plus" /> Tambah vendor</a>
    </x-judul-halaman>
    @include('master._tab')
    <div class="kartu overflow-x-auto p-0">
        <table class="tabel">
            <thead><tr><th>Nama</th><th>Layanan</th><th>Kontrak</th><th class="text-right">Akun</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($vendor as $v)
                    <tr>
                        <td class="font-semibold">{{ $v->nama }}</td>
                        <td>{{ $v->jenis_layanan->label() }}@if ($v->khusus_lab)<span class="block text-sm text-redup">Khusus gedung lab/bengkel</span>@endif</td>
                        <td class="whitespace-nowrap">{{ $v->masaKontrak() }}</td>
                        <td class="text-right tabular-nums">{{ $v->users_count }}</td>
                        @php($status = $v->statusKontrak())
                        <td>
                            <span @class(['rounded-md px-2 py-0.5 text-sm font-semibold',
                                'bg-mint text-hijau-tua' => $status === 'Berlaku',
                                'bg-amber-100 text-amber-900' => $status === 'Belum mulai',
                                'bg-red-50 text-red-800' => in_array($status, ['Berakhir', 'Nonaktif'])])>{{ $status }}</span>
                            @unless ($status === 'Berlaku')<span class="mt-0.5 block text-xs text-redup">Akun tidak dapat masuk</span>@endunless
                        </td>
                        <td class="text-right"><a href="{{ route('master.vendor.edit', $v) }}" class="tautan">Ubah</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-redup">Belum ada data.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-layouts.app>
