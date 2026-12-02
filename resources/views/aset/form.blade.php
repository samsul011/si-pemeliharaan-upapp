@php($baru = ! $aset->exists)
<x-layouts.app :judul="$baru ? 'Tambah Aset' : 'Ubah '.$aset->kode_aset">
    <x-judul-halaman :judul="$baru ? 'Tambah Aset' : 'Ubah Aset '.$aset->kode_aset" />

    <form method="POST" action="{{ $baru ? route('aset.store') : route('aset.update', $aset) }}" class="kartu grid max-w-3xl gap-4 sm:grid-cols-2" novalidate>
        @csrf
        @unless ($baru) @method('PUT') @endunless

        <div>
            <label for="nama" class="label">Nama alat / mesin</label>
            <input id="nama" name="nama" value="{{ old('nama', $aset->nama) }}" class="isian" required>
            <x-galat untuk="nama" />
        </div>
        <div>
            <label for="gedung_id" class="label">Gedung</label>
            <select id="gedung_id" name="gedung_id" class="isian" required>
                <option value="">Pilih gedung</option>
                @foreach ($gedungList as $g)
                    <option value="{{ $g->id }}" @selected(old('gedung_id', $aset->ruang?->gedung_id) == $g->id)>{{ $g->nama }}</option>
                @endforeach
            </select>
            <x-galat untuk="gedung_id" />
        </div>
        <div>
            <label for="ruang" class="label">Nama ruang</label>
            <input id="ruang" name="ruang" value="{{ old('ruang', $aset->ruang?->nama) }}" class="isian" required>
            <x-galat untuk="ruang" />
        </div>
        <div>
            <label for="lantai" class="label">Lantai</label>
            <input id="lantai" name="lantai" value="{{ old('lantai', $aset->ruang?->lantai) }}" class="isian" placeholder="mis. Lantai 1">
        </div>
        <div>
            <label for="jenis" class="label">Jenis</label>
            <input id="jenis" name="jenis" value="{{ old('jenis', $aset->jenis) }}" class="isian" placeholder="mis. Split">
        </div>
        <div>
            <label for="kapasitas" class="label">Kapasitas</label>
            <input id="kapasitas" name="kapasitas" value="{{ old('kapasitas', $aset->kapasitas) }}" class="isian" placeholder="mis. 2 PK">
        </div>
        <div>
            <label for="merek" class="label">Merek</label>
            <input id="merek" name="merek" value="{{ old('merek', $aset->merek) }}" class="isian">
        </div>
        <div>
            <label for="no_inventaris" class="label">No. inventaris</label>
            <input id="no_inventaris" name="no_inventaris" value="{{ old('no_inventaris', $aset->no_inventaris) }}" class="isian">
            <x-galat untuk="no_inventaris" />
        </div>
        <div class="sm:col-span-2">
            <label for="keterangan" class="label">Keterangan</label>
            <textarea id="keterangan" name="keterangan" rows="2" class="isian py-2">{{ old('keterangan', $aset->keterangan) }}</textarea>
        </div>
        <label class="flex min-h-11 items-center gap-3 sm:col-span-2">
            <input type="hidden" name="aktif" value="0">
            <input type="checkbox" name="aktif" value="1" class="size-5 accent-hijau" @checked(old('aktif', $aset->aktif))>
            Aset aktif digunakan
        </label>
        <div class="flex flex-wrap gap-2 sm:col-span-2">
            <button class="tombol">Simpan</button>
            <a href="{{ $baru ? route('aset.index') : route('aset.show', $aset) }}" class="tombol-garis">Batal</a>
        </div>
    </form>
</x-layouts.app>
