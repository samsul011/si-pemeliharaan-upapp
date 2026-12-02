<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mengeluarkan pengguna yang sedang masuk bila akunnya dinonaktifkan, atau bila akun vendor
 * dan kontrak vendornya sudah berakhir. Diperiksa pada setiap halaman, jadi berlaku
 * tanpa menunggu pengguna keluar sendiri.
 */
class PastikanAkunBerlaku
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ($alasan = $user->alasanTidakBolehMasuk())) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['username' => $alasan]);
        }

        return $next($request);
    }
}
