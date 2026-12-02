@props(['item'])
@php
    $aktif = false;
    if (! empty($item['params'])) {
        $aktif = request()->routeIs($item['route']) && request()->route('jenis') === ($item['params']['jenis'] ?? null);
    } elseif (! empty($item['aktif'])) {
        $aktif = request()->routeIs(...$item['aktif']);
    } else {
        $awalan = \Illuminate\Support\Str::beforeLast($item['route'], '.');
        $aktif = request()->routeIs($item['route'])
            || (str_ends_with($item['route'], '.index') && request()->routeIs($awalan.'.*') && ! request()->routeIs($awalan.'.create'));
    }
@endphp
<a href="{{ route($item['route'], $item['params'] ?? []) }}"
   @if ($aktif) aria-current="page" @endif
   class="flex min-h-11 items-center gap-3 rounded-xl px-3 font-medium transition {{ $aktif ? 'bg-white/15 text-white' : 'text-white/85 hover:bg-white/10 hover:text-white' }}">
    <x-ikon :nama="$item['ikon']" />
    <span>{{ $item['label'] }}</span>
</a>
