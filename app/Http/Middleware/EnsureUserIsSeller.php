<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsSeller
{
    /**
     * Izinkan request hanya untuk penjual yang pengajuannya sudah disetujui.
     * Penjual yang ditangguhkan otomatis kehilangan akses.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless(
            $user && $user->isSeller(),
            403,
            'Halaman ini hanya untuk penjual yang sudah disetujui.'
        );

        return $next($request);
    }
}
