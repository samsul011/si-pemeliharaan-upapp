<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
        ]);

        // Batasi 5 kali percobaan gagal per menit untuk setiap username dan alamat IP.
        $kunci = Str::lower($data['username']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            throw ValidationException::withMessages([
                'username' => 'Terlalu banyak percobaan masuk. Coba lagi dalam '.RateLimiter::availableIn($kunci).' detik.',
            ]);
        }

        $berhasil = Auth::attempt([
            'username' => $data['username'],
            'password' => $data['password'],
            'aktif' => true,
        ], $request->boolean('ingat'));

        if (! $berhasil) {
            RateLimiter::hit($kunci);

            throw ValidationException::withMessages([
                'username' => 'Nama pengguna atau kata sandi salah.',
            ]);
        }

        RateLimiter::clear($kunci);

        // Kata sandi benar, tetapi akun vendor terkunci karena kontrak vendornya tidak berlaku.
        if ($alasan = Auth::user()->alasanTidakBolehMasuk()) {
            Auth::logout();

            throw ValidationException::withMessages(['username' => $alasan]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('beranda'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
