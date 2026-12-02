@props(['tingkat'])
<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-md px-2 py-0.5 text-xs font-bold ring-1 ring-inset whitespace-nowrap '.$tingkat->warna()]) }}>{{ $tingkat->label() }}</span>
