<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membatasi halaman hanya untuk peran tertentu.
 * Contoh pemakaian di route: ->middleware('peran:pelapor,wadir')
 */
class EnsurePeran
{
    public function handle(Request $request, Closure $next, string ...$peran): Response
    {
        $user = $request->user();

        abort_unless($user && $user->punyaPeran(...$peran), 403, 'Halaman ini tidak tersedia untuk peran Anda.');

        return $next($request);
    }
}
