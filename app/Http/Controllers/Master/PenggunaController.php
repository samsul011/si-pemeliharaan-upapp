<?php

namespace App\Http\Controllers\Master;

use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Models\Unit;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PenggunaController extends Controller
{
    public function index(): View
    {
        $pengguna = User::with(['unit', 'vendor'])->orderBy('peran')->orderBy('name')->get();

        return view('master.pengguna.index', compact('pengguna'));
    }

    public function create(Request $request): View
    {
        $pengguna = new User(['aktif' => true]);
        if ($vendor = Vendor::find($request->integer('vendor_id'))) {
            $pengguna->fill(['peran' => Peran::Vendor, 'vendor_id' => $vendor->id, 'name' => $vendor->nama, 'jabatan' => 'Teknisi']);
        }

        return $this->form($pengguna);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = User::create($this->validasi($request));

        return redirect()->route('master.pengguna.index')->with('pesan', "Akun {$user->username} dibuat.");
    }

    public function edit(User $pengguna): View
    {
        return $this->form($pengguna);
    }

    public function update(Request $request, User $pengguna): RedirectResponse
    {
        $data = $this->validasi($request, $pengguna);

        // Admin tidak dapat menonaktifkan atau menurunkan perannya sendiri.
        if ($pengguna->is($request->user())) {
            $data['aktif'] = true;
            $data['peran'] = $pengguna->peran;
        }

        $pengguna->update($data);

        return redirect()->route('master.pengguna.index')->with('pesan', "Akun {$pengguna->username} diperbarui.");
    }

    private function form(User $pengguna): View
    {
        return view('master.pengguna.form', [
            'pengguna' => $pengguna,
            'unitList' => Unit::orderBy('nama')->get(),
            'vendorList' => Vendor::orderBy('nama')->get(),
        ]);
    }

    private function validasi(Request $request, ?User $pengguna = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9._-]+$/', Rule::unique('users')->ignore($pengguna)],
            'peran' => ['required', Rule::enum(Peran::class)],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'required_if:peran,pelapor', 'string', 'max:100'],
            'vendor_id' => ['nullable', 'required_if:peran,vendor', 'exists:vendor,id'],
            'password' => [$pengguna ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
            'aktif' => ['boolean'],
        ], [
            'username.regex' => 'Nama pengguna hanya boleh huruf kecil, angka, titik, garis bawah, atau tanda hubung.',
            'unit.required_if' => 'Jurusan/unit wajib diisi untuk peran pelapor.',
            'vendor_id.required_if' => 'Vendor wajib dipilih untuk akun vendor.',
        ], ['unit' => 'jurusan/unit', 'vendor_id' => 'vendor']);

        $data['unit_id'] = $this->unitDariNama($data['unit'] ?? null)?->id;
        unset($data['unit']);

        if (empty($data['password'])) {
            unset($data['password']);
        }
        $data['aktif'] = (bool) ($data['aktif'] ?? false);
        if ($data['peran'] !== Peran::Vendor->value) {
            $data['vendor_id'] = null;
        }

        return $data;
    }

    /** Jurusan/unit dicari menurut nama (tanpa membedakan huruf besar-kecil); dibuat otomatis bila belum ada. */
    private function unitDariNama(?string $nama): ?Unit
    {
        $nama = trim(preg_replace('/\s+/', ' ', (string) $nama));
        if ($nama === '') {
            return null;
        }

        return Unit::whereRaw('lower(nama) = ?', [mb_strtolower($nama)])->first()
            ?? Unit::create(['nama' => $nama, 'jenis' => 'jurusan']);
    }
}
