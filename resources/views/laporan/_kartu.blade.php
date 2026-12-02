{{-- Satu baris laporan dalam daftar --}}
<li class="kartu p-4">
    <div class="flex flex-wrap items-start justify-between gap-2">
        <div class="min-w-0">
            <a href="{{ route('laporan.show', $l) }}" class="tautan text-base">{{ $l->nomor }}</a>
            <p class="mt-1 font-semibold">{{ $l->aset->nama }} <span class="font-normal text-redup">· {{ $l->aset->kode_aset }}</span></p>
            <p class="text-sm text-redup">{{ $l->aset->ruang->gedung->nama }} · {{ $l->aset->ruang->nama }}</p>
        </div>
        <div class="flex flex-col items-end gap-1">
            <x-status-badge :status="$l->status" />
            <x-tingkat-kerusakan :tingkat="$l->tingkat_kerusakan" />
        </div>
    </div>
    <p class="mt-2 line-clamp-2 text-sm">{{ $l->jenis_kerusakan }}</p>
    <p class="mt-2 text-sm text-redup">
        {{ $l->tanggal->translatedFormat('j F Y') }} · {{ $l->pelapor->name }}@if ($l->unit) · {{ $l->unit->nama }}@endif
    </p>
    {{ $slot ?? '' }}
</li>
