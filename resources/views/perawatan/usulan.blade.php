@php($bolehUbah = auth()->user()->punyaPeran('admin_upa'))
<x-layouts.app judul="Usulan Beban Jadwal">
    <x-judul-halaman judul="Usulan Pembagian Beban Jadwal">
        <a href="{{ route('perawatan.index') }}" class="tombol-garis">Kembali ke perawatan</a>
    </x-judul-halaman>

    @if ($sumber)
        <p class="mb-4 rounded-xl border border-garis bg-white px-4 py-3 text-sm">Sumber usulan: <span class="font-semibold">{{ $sumber }}</span></p>
    @endif

    <section class="mb-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4" aria-label="Beban per kelompok">
        @php($maks = max(1, $total->max(fn ($t) => max($t['sekarang'], $t['usulan']))))
        @foreach ($total as $t)
            <div class="kartu">
                <p class="font-semibold">{{ $t['kelompok']->nama }}</p>
                <p class="mb-2 text-sm text-redup">{{ collect($t['kelompok']->bulanPerawatan())->map(fn ($b) => \Carbon\Carbon::create(null, $b)->translatedFormat('M'))->join('/') }}</p>
                <p class="text-sm">Saat ini <span class="float-right font-semibold tabular-nums">{{ $t['sekarang'] }} unit</span></p>
                <div @class(['h-2.5 rounded-full bg-latar', 'mb-2' => $adaUsulan])><div class="h-full rounded-full bg-redup/60" style="width: {{ round($t['sekarang'] / $maks * 100) }}%"></div></div>
                @if ($adaUsulan)
                    <p class="text-sm">Usulan <span class="float-right font-semibold tabular-nums">{{ $t['usulan'] }} unit</span></p>
                    <div class="h-2.5 rounded-full bg-latar"><div class="h-full rounded-full bg-hijau" style="width: {{ round($t['usulan'] / $maks * 100) }}%"></div></div>
                @endif
            </div>
        @endforeach
    </section>

    <form method="POST" action="{{ route('perawatan.usulan.simpan') }}">
        @csrf
        @if ($bolehUbah)
            <div class="kartu mb-4 max-w-xl">
                <label for="sumber" class="label">Sumber usulan</label>
                <input id="sumber" name="sumber" value="{{ old('sumber', $sumber) }}" class="isian" placeholder="mis. Analisis keseimbangan beban jadwal perawatan 2026">
            </div>
        @endif
        <div class="kartu overflow-x-auto p-0">
            <table class="tabel">
                <thead><tr><th>Gedung</th><th class="text-right">Unit AC</th><th>Kelompok saat ini</th><th>Usulan</th></tr></thead>
                <tbody>
                    @foreach ($gedung as $g)
                        @php($usul = $g->usulanKelompok?->kelompok_rotasi_id)
                        <tr @class(['bg-amber-50' => $usul && $usul !== $g->kelompok_rotasi_id])>
                            <td class="font-semibold">{{ $g->nama }}</td>
                            <td class="text-right tabular-nums">{{ $jumlahAc[$g->id] ?? 0 }}</td>
                            <td>{{ $g->kelompokRotasi?->nama ?? '—' }}</td>
                            <td>
                                @if ($bolehUbah)
                                    <label class="sr-only" for="usulan-{{ $g->id }}">Usulan kelompok {{ $g->nama }}</label>
                                    <select id="usulan-{{ $g->id }}" name="usulan[{{ $g->id }}]" class="isian min-h-10 min-w-36 py-1">
                                        <option value="">—</option>
                                        @foreach ($kelompok as $k)
                                            <option value="{{ $k->id }}" @selected($usul === $k->id)>{{ $k->nama }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    {{ $g->usulanKelompok?->kelompokRotasi?->nama ?? '—' }}
                                @endif
                                @if ($usul && $usul !== $g->kelompok_rotasi_id)<span class="ml-1 text-sm font-semibold text-amber-800">pindah</span>@endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($bolehUbah)
            <button class="tombol mt-4">Simpan usulan</button>
        @endif
    </form>
</x-layouts.app>
