<?php

namespace App\Http\Controllers\Master;

use App\Enums\JenisLayananVendor;
use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VendorController extends Controller
{
    public function index(): View
    {
        return view('master.vendor.index', ['vendor' => Vendor::withCount('users')->orderBy('nama')->get()]);
    }

    public function create(): View
    {
        return view('master.vendor.form', ['vendor' => new Vendor(['aktif' => true])]);
    }

    /** Vendor baru dibuat bersama akun pertamanya. Akun tambahan dibuat di Data › Pengguna. */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request, baru: true);
        $akun = Arr::only($data, ['username', 'password']);
        $data = Arr::except($data, ['username', 'password']);

        $vendor = DB::transaction(function () use ($data, $akun) {
            $vendor = Vendor::create($data);
            User::create([
                'name' => $vendor->nama,
                'username' => $akun['username'],
                'password' => $akun['password'],
                'peran' => Peran::Vendor,
                'jabatan' => 'Teknisi',
                'vendor_id' => $vendor->id,
                'aktif' => true,
            ]);

            return $vendor;
        });

        return redirect()->route('master.vendor.index')
            ->with('pesan', "{$vendor->nama} ditambahkan dengan akun {$akun['username']}.");
    }

    public function edit(Vendor $vendor): View
    {
        return view('master.vendor.form', ['vendor' => $vendor->load(['users' => fn ($q) => $q->orderBy('username')])]);
    }

    public function update(Request $request, Vendor $vendor): RedirectResponse
    {
        $vendor->update($this->validasi($request));

        return redirect()->route('master.vendor.index')->with('pesan', "{$vendor->nama} diperbarui.");
    }

    private function validasi(Request $request, bool $baru = false): array
    {
        // Akun pertama vendor hanya diisi saat menambah vendor.
        $aturanAkun = $baru ? [
            'username' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9._-]+$/', Rule::unique('users')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ] : [];

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'jenis_layanan' => ['required', Rule::enum(JenisLayananVendor::class)],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'kontrak_mulai' => ['required', 'date'],
            'kontrak_selesai' => ['required', 'date', 'after_or_equal:kontrak_mulai'],
            'khusus_lab' => ['boolean'],
            'aktif' => ['boolean'],
            ...$aturanAkun,
        ], [
            'kontrak_selesai.after_or_equal' => 'Tanggal selesai kontrak tidak boleh sebelum tanggal mulai.',
            'username.regex' => 'Nama pengguna hanya boleh huruf kecil, angka, titik, garis bawah, atau tanda hubung.',
        ], [
            'username' => 'nama pengguna', 'password' => 'kata sandi',
            'jenis_layanan' => 'jenis layanan', 'no_hp' => 'nomor HP',
            'kontrak_mulai' => 'tanggal mulai kontrak', 'kontrak_selesai' => 'tanggal selesai kontrak',
        ]);
        $data['khusus_lab'] = (bool) ($data['khusus_lab'] ?? false);
        $data['aktif'] = (bool) ($data['aktif'] ?? false);

        return $data;
    }
}
