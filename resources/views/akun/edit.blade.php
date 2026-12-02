<x-layouts.app judul="Akun Saya">
    <x-judul-halaman judul="Akun Saya" />

    <nav class="mb-5 flex flex-wrap gap-2" aria-label="Akun saya">
        @foreach (['data' => 'Data akun', 'ubah' => 'Edit data akun', 'sandi' => 'Ganti kata sandi'] as $kunci => $label)
            <a href="{{ route('akun.edit', $kunci === 'data' ? [] : ['tab' => $kunci]) }}" @if ($tab === $kunci) aria-current="page" @endif
               class="inline-flex items-center rounded-xl px-4 py-2 font-semibold {{ $tab === $kunci ? 'bg-hijau text-white' : 'bg-white text-teks ring-1 ring-garis hover:ring-hijau' }}">{{ $label }}</a>
        @endforeach
    </nav>

    <div class="max-w-2xl">
        @if ($tab === 'ubah')
        <section class="kartu" aria-labelledby="judul-ubah-akun">
            <h2 id="judul-ubah-akun" class="mb-3 text-lg font-bold">Edit data akun</h2>
            <form method="POST" action="{{ route('akun.data') }}" class="grid gap-4" novalidate>
                @csrf
                @method('PUT')
                <div>
                    <label for="name" class="label">Nama</label>
                    <input id="name" name="name" class="isian" value="{{ old('name', $user->name) }}" required maxlength="100" autocomplete="name">
                    <x-galat untuk="name" />
                </div>
                <div>
                    <label for="username" class="label">Nama pengguna <span class="font-normal text-redup">(untuk masuk; huruf kecil, angka, titik, - atau _)</span></label>
                    <input id="username" name="username" class="isian" value="{{ old('username', $user->username) }}" required maxlength="50" autocomplete="username" autocapitalize="none">
                    <x-galat untuk="username" />
                </div>
                <div>
                    <label for="email" class="label">Email <span class="font-normal text-redup">(boleh dikosongkan)</span></label>
                    <input id="email" name="email" type="email" class="isian" value="{{ old('email', $user->email) }}" maxlength="255" autocomplete="email">
                    <x-galat untuk="email" />
                </div>
                <div>
                    <label for="jabatan" class="label">Jabatan <span class="font-normal text-redup">(boleh dikosongkan)</span></label>
                    <input id="jabatan" name="jabatan" class="isian" value="{{ old('jabatan', $user->jabatan) }}" maxlength="100">
                    <x-galat untuk="jabatan" />
                </div>
                <p class="text-sm text-redup">Peran{{ $user->unit ? ', jurusan/unit' : '' }}{{ $user->vendor ? ', vendor' : '' }} hanya dapat diubah Admin UPA.</p>
                <div class="flex flex-wrap gap-2">
                    <button class="tombol">Simpan data akun</button>
                    <a href="{{ route('akun.edit') }}" class="tombol-garis">Batal</a>
                </div>
            </form>
        </section>
        @elseif ($tab === 'sandi')
        <section class="kartu" aria-labelledby="judul-kata-sandi">
            <h2 id="judul-kata-sandi" class="mb-3 text-lg font-bold">Ganti kata sandi</h2>
            <form method="POST" action="{{ route('akun.kata-sandi') }}" class="grid gap-4" novalidate>
                @csrf
                @method('PUT')
                <div>
                    <label for="kata_sandi_lama" class="label">Kata sandi lama</label>
                    <input id="kata_sandi_lama" name="kata_sandi_lama" type="password" class="isian" autocomplete="current-password">
                    <x-galat untuk="kata_sandi_lama" />
                </div>
                <div>
                    <label for="password" class="label">Kata sandi baru <span class="font-normal text-redup">(minimal 8 karakter)</span></label>
                    <input id="password" name="password" type="password" class="isian" autocomplete="new-password">
                    <x-galat untuk="password" />
                </div>
                <div>
                    <label for="password_confirmation" class="label">Ulangi kata sandi baru</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" class="isian" autocomplete="new-password">
                </div>
                <div>
                    <button class="tombol">Simpan kata sandi</button>
                </div>
            </form>
        </section>
        @else
        <section class="kartu" aria-labelledby="judul-data-akun">
            <h2 id="judul-data-akun" class="mb-3 text-lg font-bold">Data akun</h2>
            <dl class="grid gap-x-6 gap-y-2.5 sm:grid-cols-[150px_1fr]">
                <dt class="text-redup">Nama</dt><dd class="font-semibold">{{ $user->name }}</dd>
                <dt class="text-redup">Nama pengguna</dt><dd>{{ $user->username }}</dd>
                <dt class="text-redup">Email</dt><dd>{{ $user->email ?: '—' }}</dd>
                <dt class="text-redup">Peran</dt><dd>{{ $user->peran->label() }}</dd>
                <dt class="text-redup">Jabatan</dt><dd>{{ $user->jabatan ?: '—' }}</dd>
                @if ($user->unit)
                    <dt class="text-redup">Jurusan / unit</dt><dd>{{ $user->unit->nama }}</dd>
                @endif
                @if ($user->vendor)
                    <dt class="text-redup">Vendor</dt><dd>{{ $user->vendor->nama }}</dd>
                @endif
            </dl>
            <a href="{{ route('akun.edit', ['tab' => 'ubah']) }}" class="tombol-garis mt-4">Edit data akun</a>
        </section>

        @endif
    </div>
</x-layouts.app>
