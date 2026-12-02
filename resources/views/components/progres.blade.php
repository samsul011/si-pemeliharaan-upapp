@props(['nilai', 'dari', 'label' => null])
@php($persen = $dari > 0 ? (int) round($nilai / $dari * 100) : 0)
{{-- Batang progres realisasi, mis. 120 dari 202 unit --}}
<div {{ $attributes }}>
    <div class="flex items-baseline justify-between gap-2 text-sm">
        <span class="text-redup">{{ $label }}</span>
        <span class="tabular-nums"><span class="font-semibold text-teks">{{ $nilai }}</span>/{{ $dari }} · {{ $persen }}%</span>
    </div>
    <div class="mt-1 h-2.5 overflow-hidden rounded-full bg-latar" role="progressbar" aria-valuenow="{{ $persen }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ $label }}">
        <div class="h-full rounded-full bg-hijau" style="width: {{ min(100, $persen) }}%"></div>
    </div>
</div>
