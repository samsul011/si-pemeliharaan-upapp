@php($tab = in_array(request('tab'), ['berjalan'], true) ? request('tab') : 'menunggu')
@php($tingkat = \App\Enums\TingkatKerusakan::tryFrom((string) request('tingkat')))
@php($jumlahTingkat = $antrean->countBy(fn ($i) => $i['laporan']->tingkat_kerusakan->value)->all())
@php($antreanTampil = $tingkat ? $antrean->filter(fn ($i) => $i['laporan']->tingkat_kerusakan === $tingkat) : $antrean)
<x-layouts.app judul="Antrean Perbaikan">
    <x-judul-halaman judul="Antrean Perbaikan" />

    <nav class="mb-5 flex flex-wrap gap-2" aria-label="Antrean">
        @foreach (['menunggu' => ['Menunggu penugasan', $antrean->count()], 'berjalan' => ['Sedang berjalan', $sedangDikerjakan->count()]] as $kunci => [$label, $jumlah])
            <a href="{{ route('antrean.index', $kunci === 'menunggu' ? [] : ['tab' => $kunci]) }}" @if ($tab === $kunci) aria-current="page" @endif
               class="inline-flex items-center gap-2 rounded-xl px-4 py-2 font-semibold {{ $tab === $kunci ? 'bg-hijau text-white' : 'bg-white text-teks ring-1 ring-garis hover:ring-hijau' }}">
                {{ $label }}
                <span class="rounded-full px-2 text-sm tabular-nums {{ $tab === $kunci ? 'bg-white/20' : 'bg-latar' }}">{{ $jumlah }}</span>
            </a>
        @endforeach
    </nav>

    @if ($tab === 'menunggu')
        <x-tab-tingkat :jumlah="$jumlahTingkat" :aktif="$tingkat" :url="fn ($t) => route('antrean.index', $t ? ['tingkat' => $t] : [])" />
        @if ($antreanTampil->isEmpty())
            <x-kosong>{{ $tingkat ? 'Tidak ada laporan '.strtolower($tingkat->label()).' yang menunggu penugasan vendor.' : 'Tidak ada laporan yang menunggu penugasan vendor.' }}</x-kosong>
        @else
            <ol class="space-y-3">
                @foreach ($antreanTampil as $item)
                    @include('antrean._kartu')
                @endforeach
            </ol>
        @endif
    @else
        @include('antrean._berjalan')
    @endif
</x-layouts.app>
