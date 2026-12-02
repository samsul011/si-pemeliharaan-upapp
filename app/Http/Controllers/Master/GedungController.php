<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Gedung;
use App\Models\KelompokRotasi;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GedungController extends Controller
{
    public function index(): View
    {
        $gedung = Gedung::with(['kelompokRotasi', 'unit'])
            ->withCount(['ruang', 'aset'])
            ->orderBy('kelompok_rotasi_id')
            ->orderBy('nama')
            ->get();

        return view('master.gedung.index', compact('gedung'));
    }

    public function create(): View
    {
        return $this->form(new Gedung());
    }

    public function store(Request $request): RedirectResponse
    {
        $gedung = Gedung::create($this->validasi($request));

        return redirect()->route('master.gedung.index')->with('pesan', "Gedung {$gedung->nama} ditambahkan.");
    }

    public function edit(Gedung $gedung): View
    {
        return $this->form($gedung);
    }

    public function update(Request $request, Gedung $gedung): RedirectResponse
    {
        $gedung->update($this->validasi($request, $gedung));

        return redirect()->route('master.gedung.index')->with('pesan', "Gedung {$gedung->nama} diperbarui.");
    }

    private function form(Gedung $gedung): View
    {
        return view('master.gedung.form', [
            'gedung' => $gedung,
            'kelompokList' => KelompokRotasi::orderBy('nomor')->get(),
            'unitList' => Unit::orderBy('nama')->get(),
        ]);
    }

    private function validasi(Request $request, ?Gedung $gedung = null): array
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:10', 'regex:/^[A-Z0-9]+$/', Rule::unique('gedung')->ignore($gedung)],
            'nama' => ['required', 'string', 'max:100'],
            'kelompok_rotasi_id' => ['nullable', 'exists:kelompok_rotasi,id'],
            'unit_id' => ['nullable', 'exists:unit,id'],
            'is_lab' => ['boolean'],
        ], ['kode.regex' => 'Kode hanya boleh huruf kapital dan angka, tanpa spasi.'], [
            'kelompok_rotasi_id' => 'kelompok rotasi', 'unit_id' => 'jurusan/unit',
        ]);

        // Kode gedung dipakai dalam kode aset, jadi tidak diubah setelah gedung dibuat.
        if ($gedung) {
            $data['kode'] = $gedung->kode;
        }
        $data['is_lab'] = (bool) ($data['is_lab'] ?? false);

        return $data;
    }
}
