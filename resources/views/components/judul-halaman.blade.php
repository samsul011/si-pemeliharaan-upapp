@props(['judul', 'keterangan' => null])
<div class="mb-6 flex flex-wrap items-end justify-between gap-3">
    <div class="min-w-0">
        <h1 class="text-2xl font-bold md:text-3xl">{{ $judul }}</h1>
        @if ($keterangan)
            <p class="mt-1 text-redup">{{ $keterangan }}</p>
        @endif
    </div>
    @if ($slot->isNotEmpty())
        <div class="flex flex-wrap gap-2">{{ $slot }}</div>
    @endif
</div>
