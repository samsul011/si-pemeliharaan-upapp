<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Halaman akun sendiri: setiap pengguna dapat melihat dan mengubah data akunnya serta mengganti kata sandi.
 * Peran, jurusan/unit, dan vendor tetap diatur Admin UPA.
 */
class AkunController extends Controller
{
    public function edit(Request $request): View
    {
        $tab = in_array($request->query('tab'), ['ubah', 'sandi'], true) ? $request->query('tab') : 'data';

        return view('akun.edit', ['user' => $request->user()->load('unit', 'vendor'), 'tab' => $tab]);
    }

    public function ubahData(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9._-]+$/', Rule::unique('users')->ignore($user)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'jabatan' => ['nullable', 'string', 'max:100'],
        ], [
            'username.regex' => 'Nama pengguna hanya boleh huruf kecil, angka, titik, garis bawah, atau tanda hubung.',
        ], [
            'name' => 'nama', 'username' => 'nama pengguna', 'email' => 'email',
        ]);

        $user->update($data);

        return redirect()->route('akun.edit')->with('pesan', 'Data akun berhasil diperbarui.');
    }

    public function kataSandi(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kata_sandi_lama' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:kata_sandi_lama'],
        ], [
            'password.different' => 'Kata sandi baru harus berbeda dari kata sandi lama.',
        ], [
            'password' => 'kata sandi baru',
        ]);

        $request->user()->update(['password' => $data['password']]);

        return redirect()->route('akun.edit', ['tab' => 'sandi'])->with('pesan', 'Kata sandi berhasil diganti.');
    }
}
