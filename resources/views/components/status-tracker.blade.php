@props(['laporan', 'waktu' => []])
{{-- Lima tahap status laporan beserta waktunya --}}
<ol class="grid grid-cols-1 gap-2 sm:grid-cols-5" aria-label="Tahap laporan">
    @foreach (\App\Enums\StatusLaporan::cases() as $tahap)
        @php
            $selesai = $tahap->urutan() <= $laporan->status->urutan();
            $sekarang = $tahap === $laporan->status;
        @endphp
        <li class="flex items-center gap-3 rounded-xl border px-3 py-2.5 sm:flex-col sm:items-start sm:gap-1
                   {{ $sekarang ? 'border-hijau bg-muda' : ($selesai ? 'border-garis bg-white' : 'border-dashed border-garis bg-white/50') }}"
            @if ($sekarang) aria-current="step" @endif>
            <span class="grid size-7 shrink-0 place-items-center rounded-full text-sm font-bold
                         {{ $selesai ? 'bg-hijau text-white' : 'bg-latar text-redup' }}">
                @if ($selesai && ! $sekarang)
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg>
                @else
                    {{ $tahap->urutan() }}
                @endif
            </span>
            <span>
                <span class="block font-semibold {{ $selesai ? 'text-teks' : 'text-redup' }}">{{ $tahap->label() }}</span>
                <span class="block text-sm text-redup">
                    {{ isset($waktu[$tahap->value]) ? $waktu[$tahap->value]->translatedFormat('j M Y, H.i') : 'Belum' }}
                </span>
            </span>
        </li>
    @endforeach
</ol>
