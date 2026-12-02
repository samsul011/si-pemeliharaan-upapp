@php
    // Tab menu "Data": AC untuk semua petugas UPA, tab lainnya khusus Admin UPA.
    $tab = ['aset.*' => ['AC', route('aset.index')]];
    if (auth()->user()->punyaPeran('admin_upa')) {
        $tab += [
            'master.gedung.*' => ['Gedung', route('master.gedung.index')],
            'master.vendor.*' => ['Vendor', route('master.vendor.index')],
            'master.pengguna.*' => ['Pengguna', route('master.pengguna.index')],
        ];
    }
@endphp
@if (count($tab) > 1)
    <nav class="mb-5 flex flex-wrap gap-2" aria-label="Data">
        @foreach ($tab as $pola => [$label, $url])
            <a href="{{ $url }}" @if (request()->routeIs($pola)) aria-current="page" @endif
               class="rounded-xl px-4 py-2 font-semibold {{ request()->routeIs($pola) ? 'bg-hijau text-white' : 'bg-white text-teks ring-1 ring-garis hover:ring-hijau' }}">{{ $label }}</a>
        @endforeach
    </nav>
@endif
