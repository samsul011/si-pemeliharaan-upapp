@php($baru = ! $pengguna->exists)
<x-layouts.app :judul="$baru ? 'Tambah Pengguna' : 'Ubah Pengguna'">
    <x-judul-halaman :judul="$baru ? 'Tambah Pengguna' : 'Ubah '.$pengguna->name" />
    <form method="POST" action="{{ $baru ? route('master.pengguna.store') : route('master.pengguna.update', $pengguna) }}" class="kartu grid max-w-3xl gap-4 sm:grid-cols-2" novalidate>
        @csrf
        @unless ($baru) @method('PUT') @endunless
        <div>
            <label for="name" class="label">Nama lengkap</label>
            <input id="name" name="name" value="{{ old('name', $pengguna->name) }}" class="isian">
            <x-galat untuk="name" />
        </div>
        <div>
            <label for="username" class="label">Nama pengguna (untuk masuk)</label>
            <input id="username" name="username" value="{{ old('username', $pengguna->username) }}" class="isian" autocapitalize="none" placeholder="mis. kajur.sipil">
            <x-galat untuk="username" />
        </div>
        <div>
            <label for="peran" class="label">Peran</label>
            <select id="peran" name="peran" class="isian" @disabled(! $baru && $pengguna->is(auth()->user()))>
                @foreach (\App\Enums\Peran::cases() as $p)
                    <option value="{{ $p->value }}" @selected(old('peran', $pengguna->peran?->value) === $p->value)>{{ $p->label() }}</option>
                @endforeach
            </select>
            @if (! $baru && $pengguna->is(auth()->user()))
                <input type="hidden" name="peran" value="{{ $pengguna->peran->value }}">
                <p class="mt-1 text-sm text-redup">Anda tidak dapat mengubah peran akun sendiri.</p>
            @endif
            <x-galat untuk="peran" />
        </div>
        <div>
            <label for="jabatan" class="label">Jabatan</label>
            <input id="jabatan" name="jabatan" value="{{ old('jabatan', $pengguna->jabatan) }}" class="isian" placeholder="mis. Ketua Jurusan">
        </div>
        <div>
            <label for="unit" class="label">Jurusan / unit <span class="font-normal text-redup">(wajib untuk pelapor)</span></label>
            <input id="unit" name="unit" list="daftar-unit" value="{{ old('unit', $pengguna->unit?->nama) }}" class="isian" autocomplete="off" placeholder="mis. Teknik Sipil">
            <datalist id="daftar-unit">
                @foreach ($unitList as $u)
                    <option value="{{ $u->nama }}"></option>
                @endforeach
            </datalist>
            <x-galat untuk="unit" />
        </div>
        <div>
            <label for="vendor_id" class="label">Vendor <span class="font-normal text-redup">(wajib untuk akun vendor)</span></label>
            <select id="vendor_id" name="vendor_id" class="isian">
                <option value="">—</option>
                @foreach ($vendorList as $v)
                    <option value="{{ $v->id }}" @selected(old('vendor_id', $pengguna->vendor_id) == $v->id)>{{ $v->nama }}</option>
                @endforeach
            </select>
            <x-galat untuk="vendor_id" />
        </div>
        <div>
            <label for="password" class="label">Kata sandi {{ $baru ? '' : '(kosongkan bila tidak diganti)' }}</label>
            <input id="password" name="password" type="password" class="isian" autocomplete="new-password">
            <x-galat untuk="password" />
        </div>
        <div>
            <label for="password_confirmation" class="label">Ulangi kata sandi</label>
            <input id="password_confirmation" name="password_confirmation" type="password" class="isian" autocomplete="new-password">
        </div>
        <label class="flex min-h-11 items-center gap-3 sm:col-span-2">
            <input type="hidden" name="aktif" value="0">
            <input type="checkbox" name="aktif" value="1" class="size-5 accent-hijau" @checked(old('aktif', $pengguna->aktif))
                   @disabled(! $baru && $pengguna->is(auth()->user()))>
            Akun aktif (dapat masuk)
        </label>
        <div class="flex gap-2 sm:col-span-2">
            <button class="tombol">Simpan</button>
            <a href="{{ route('master.pengguna.index') }}" class="tombol-garis">Batal</a>
        </div>
    </form>
</x-layouts.app>
