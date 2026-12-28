<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAffiliate
{
    /**
     * Izinkan request hanya untuk affiliate yang pengajuannya sudah disetujui.
     * Affiliate yang ditangguhkan otomatis kehilangan akses.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless(
            $user && $user->isAffiliate(),
            403,
            'Halaman ini hanya untuk affiliate yang sudah disetujui.'
        );

        return $next($request);
    }
}
