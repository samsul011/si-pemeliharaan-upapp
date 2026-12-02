{{-- Satu laporan dalam antrean beserta formulir penugasan vendor. --}}
@php($l = $item['laporan'])
<li class="kartu p-4">
    <div class="flex items-start gap-3">
        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-hijau-tua text-lg font-bold text-white" aria-label="Urutan {{ $item['posisi'] }}">{{ $item['posisi'] }}</span>
        <div class="min-w-0 grow">
            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                <a href="{{ route('laporan.show', $l) }}" class="tautan text-base">{{ $l->nomor }}</a>
                <x-tingkat-kerusakan :tingkat="$l->tingkat_kerusakan" />
                <span class="text-sm text-redup">Masuk {{ $l->created_at->translatedFormat('j M Y H.i') }}</span>
            </div>
            <p class="mt-1 font-semibold">{{ $l->aset->nama }} <span class="font-normal text-redup">· {{ $l->aset->kode_aset }}</span></p>
            <p class="text-sm text-redup">{{ $l->aset->ruang->gedung->nama }} · {{ $l->aset->ruang->nama }}{{ $l->unit ? ' · '.$l->unit->nama : '' }}</p>
            <p class="mt-1 text-sm">{{ \Illuminate\Support\Str::limit($l->jenis_kerusakan, 140) }}</p>
        </div>
    </div>

    <form method="POST" action="{{ route('laporan.tugaskan', $l) }}" class="mt-4 grid gap-3 border-t border-garis pt-4 sm:grid-cols-[1fr_170px_auto]">
        @csrf
        @if ($item['slot'])
            <input type="hidden" name="jam" value="{{ $item['slot']['mulai']->format('H:i') }}">
        @endif
        <div>
            <label for="vendor-{{ $l->id }}" class="label">Vendor pelaksana</label>
            <select id="vendor-{{ $l->id }}" name="vendor_id" class="isian" required>
                <option value="">Pilih vendor</option>
                @foreach ($vendorList as $v)
                    <option value="{{ $v->id }}">{{ $v->nama }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="tanggal-{{ $l->id }}" class="label">Tanggal</label>
            <input id="tanggal-{{ $l->id }}" type="date" name="tanggal" class="isian" required data-bulan-dulu
                   value="{{ $item['slot'] ? $item['slot']['mulai']->format('Y-m-d') : '' }}">
        </div>
        <div class="flex items-end">
            <button class="tombol w-full">Tugaskan</button>
        </div>
        <p class="text-sm text-redup sm:col-span-3">
            @if ($item['slot'])
                Usulan tanggal: <span class="font-semibold text-teks">{{ $item['slot']['mulai']->translatedFormat('l, j F Y') }}</span>
            @else
                Belum ada jadwal kosong dalam {{ config('upa.batas_cari_hari') }} hari ke depan.
            @endif
        </p>
        @if ($errors->getBag('tugaskan'.$l->id)->any())
            <div class="text-sm text-red-700 sm:col-span-3" role="alert">
                @foreach ($errors->getBag('tugaskan'.$l->id)->all() as $galat)
                    <p>{{ $galat }}</p>
                @endforeach
            </div>
        @endif
    </form>
</li>
