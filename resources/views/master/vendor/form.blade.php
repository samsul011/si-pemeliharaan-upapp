@php($baru = ! $vendor->exists)
<x-layouts.app :judul="$baru ? 'Tambah Vendor' : 'Ubah Vendor'">
    <x-judul-halaman :judul="$baru ? 'Tambah Vendor' : 'Ubah '.$vendor->nama" />
    <form method="POST" action="{{ $baru ? route('master.vendor.store') : route('master.vendor.update', $vendor) }}" class="kartu grid max-w-2xl gap-4 sm:grid-cols-2" novalidate>
        @csrf
        @unless ($baru) @method('PUT') @endunless
        <div>
            <label for="nama" class="label">Nama vendor</label>
            <input id="nama" name="nama" value="{{ old('nama', $vendor->nama) }}" class="isian">
            <x-galat untuk="nama" />
        </div>
        <div>
            <label for="jenis_layanan" class="label">Jenis layanan</label>
            <select id="jenis_layanan" name="jenis_layanan" class="isian">
                @foreach (\App\Enums\JenisLayananVendor::cases() as $j)
                    <option value="{{ $j->value }}" @selected(old('jenis_layanan', $vendor->jenis_layanan?->value) === $j->value)>{{ $j->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="no_hp" class="label">No. HP</label>
            <input id="no_hp" name="no_hp" value="{{ old('no_hp', $vendor->no_hp) }}" class="isian" inputmode="tel">
            <x-galat untuk="no_hp" />
        </div>
        <div>
            <label for="alamat" class="label">Alamat</label>
            <input id="alamat" name="alamat" value="{{ old('alamat', $vendor->alamat) }}" class="isian">
        </div>
        <div>
            <label for="kontrak_mulai" class="label">Kontrak mulai</label>
            <input id="kontrak_mulai" name="kontrak_mulai" type="date" class="isian"
                   value="{{ old('kontrak_mulai', $vendor->kontrak_mulai?->format('Y-m-d') ?? ($baru ? today()->format('Y-m-d') : '')) }}">
            <x-galat untuk="kontrak_mulai" />
        </div>
        <div>
            <label for="kontrak_selesai" class="label">Kontrak selesai</label>
            <input id="kontrak_selesai" name="kontrak_selesai" type="date" class="isian"
                   value="{{ old('kontrak_selesai', $vendor->kontrak_selesai?->format('Y-m-d') ?? ($baru ? today()->endOfMonth()->format('Y-m-d') : '')) }}">
            <x-galat untuk="kontrak_selesai" />
        </div>
        <p class="-mt-2 text-sm text-redup sm:col-span-2">Di luar tanggal kontrak, semua akun vendor ini tidak dapat masuk dan vendor tidak dapat dipilih untuk pekerjaan baru.</p>
        <label class="flex min-h-11 items-center gap-3 sm:col-span-2">
            <input type="hidden" name="khusus_lab" value="0">
            <input type="checkbox" name="khusus_lab" value="1" class="size-5 accent-hijau" @checked(old('khusus_lab', $vendor->khusus_lab))>
            Khusus gedung laboratorium/bengkel (perawatan AC)
        </label>
        <label class="flex min-h-11 items-center gap-3 sm:col-span-2">
            <input type="hidden" name="aktif" value="0">
            <input type="checkbox" name="aktif" value="1" class="size-5 accent-hijau" @checked(old('aktif', $vendor->aktif))>
            Vendor aktif
        </label>

        @if ($baru)
            <div role="group" aria-labelledby="judul-akun" class="grid gap-4 border-t border-garis pt-4 sm:col-span-2 sm:grid-cols-2">
                <p id="judul-akun" class="font-semibold sm:col-span-2">Akun vendor</p>
                <div class="sm:col-span-2">
                    <label for="username" class="label">Nama pengguna (untuk masuk)</label>
                    <input id="username" name="username" value="{{ old('username') }}" class="isian" autocomplete="off" autocapitalize="none" placeholder="mis. cv.sejuk">
                    <x-galat untuk="username" />
                </div>
                <div>
                    <label for="password" class="label">Kata sandi</label>
                    <input id="password" name="password" type="password" class="isian" autocomplete="new-password">
                    <x-galat untuk="password" />
                </div>
                <div>
                    <label for="password_confirmation" class="label">Ulangi kata sandi</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" class="isian" autocomplete="new-password">
                </div>
            </div>
        @else
            <div class="border-t border-garis pt-4 sm:col-span-2">
                <p class="font-semibold">Akun vendor</p>
                @forelse ($vendor->users as $u)
                    <p class="mt-1">
                        <a href="{{ route('master.pengguna.edit', $u) }}" class="tautan">{{ $u->username }}</a>
                        <span class="text-sm text-redup">· {{ $u->name }}{{ $u->aktif ? '' : ' · nonaktif' }}</span>
                    </p>
                @empty
                    <p class="mt-1 text-sm text-redup">Belum ada akun.</p>
                @endforelse
                <a href="{{ route('master.pengguna.create', ['vendor_id' => $vendor->id]) }}" class="tautan mt-2 inline-block text-sm">Tambah akun untuk vendor ini</a>
            </div>
        @endif
        <div class="flex gap-2 sm:col-span-2">
            <button class="tombol">Simpan</button>
            <a href="{{ route('master.vendor.index') }}" class="tombol-garis">Batal</a>
        </div>
    </form>
</x-layouts.app>
