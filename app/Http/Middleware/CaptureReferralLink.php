<?php

namespace App\Http\Middleware;

use App\Support\ReferralLink;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Simpan kode dari ?ref= di cookie. Kode terakhir yang dibuka menggantikan yang lama.
 * Tidak memeriksa kodenya ada atau tidak; itu dilakukan checkout lewat ReferralService.
 */
class CaptureReferralLink
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $code = $request->isMethod('GET')
            ? ReferralLink::normalize($request->query('ref'))
            : null;

        if ($code !== null) {
            $response->headers->setCookie(
                cookie(ReferralLink::COOKIE, $code, ReferralLink::DAYS * 24 * 60)
            );
        }

        return $response;
    }
}
