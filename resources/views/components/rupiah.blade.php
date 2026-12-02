@props(['nilai'])
{{-- Menampilkan angka sebagai Rupiah, mis. Rp 350.000 --}}
<span {{ $attributes->merge(['class' => 'tabular-nums whitespace-nowrap']) }}>Rp {{ number_format((int) $nilai, 0, ',', '.') }}</span>
