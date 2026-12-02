@php($baru = ! $gedung->exists)
<x-layouts.app :judul="$baru ? 'Tambah Gedung' : 'Ubah Gedung'">
    <x-judul-halaman :judul="$baru ? 'Tambah Gedung' : 'Ubah '.$gedung->nama" />
    <form method="POST" action="{{ $baru ? route('master.gedung.store') : route('master.gedung.update', $gedung) }}" class="kartu grid max-w-2xl gap-4 sm:grid-cols-2" novalidate>
        @csrf
        @unless ($baru) @method('PUT') @endunless
        <div>
            <label for="kode" class="label">Kode gedung</label>
            <input id="kode" name="kode" value="{{ old('kode', $gedung->kode) }}" class="isian uppercase" maxlength="10" @disabled(! $baru) placeholder="mis. TIK">
            <p class="mt-1 text-sm text-redup">Dipakai dalam kode aset (AC-TIK-001){{ $baru ? '' : ', tidak dapat diubah' }}.</p>
            <x-galat untuk="kode" />
            @unless ($baru)<input type="hidden" name="kode" value="{{ $gedung->kode }}">@endunless
        </div>
        <div>
            <label for="nama" class="label">Nama gedung</label>
            <input id="nama" name="nama" value="{{ old('nama', $gedung->nama) }}" class="isian">
            <x-galat untuk="nama" />
        </div>
        <div>
            <label for="kelompok_rotasi_id" class="label">Kelompok rotasi perawatan AC</label>
            <select id="kelompok_rotasi_id" name="kelompok_rotasi_id" class="isian">
                <option value="">—</option>
                @foreach ($kelompokList as $k)
                    <option value="{{ $k->id }}" @selected(old('kelompok_rotasi_id', $gedung->kelompok_rotasi_id) == $k->id)>
                        {{ $k->nama }} ({{ collect($k->bulanPerawatan())->map(fn ($b) => \Carbon\Carbon::create(null, $b)->translatedFormat('M'))->join('/') }})
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="unit_id" class="label">Jurusan / unit pemilik</label>
            <select id="unit_id" name="unit_id" class="isian">
                <option value="">—</option>
                @foreach ($unitList as $u)
                    <option value="{{ $u->id }}" @selected(old('unit_id', $gedung->unit_id) == $u->id)>{{ $u->nama }}</option>
                @endforeach
            </select>
        </div>
        <label class="flex min-h-11 items-center gap-3 sm:col-span-2">
            <input type="hidden" name="is_lab" value="0">
            <input type="checkbox" name="is_lab" value="1" class="size-5 accent-hijau" @checked(old('is_lab', $gedung->is_lab))>
            Gedung laboratorium/bengkel (perawatan AC oleh vendor khusus lab)
        </label>
        <div class="flex gap-2 sm:col-span-2">
            <button class="tombol">Simpan</button>
            <a href="{{ route('master.gedung.index') }}" class="tombol-garis">Batal</a>
        </div>
    </form>
</x-layouts.app>
