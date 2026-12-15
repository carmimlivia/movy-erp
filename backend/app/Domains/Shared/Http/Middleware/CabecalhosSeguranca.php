<?php

namespace App\Domains\Shared\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Cabeçalhos de segurança em toda resposta da API. */
class CabecalhosSeguranca
{
    public function handle(Request $request, Closure $next): Response
    {
        $r = $next($request);
        $r->headers->set('X-Content-Type-Options', 'nosniff');
        $r->headers->set('X-Frame-Options', 'DENY');
        $r->headers->set('Referrer-Policy', 'no-referrer');
        $r->headers->set('Content-Security-Policy', "default-src 'none'; frame-ancestors 'none'");
        $r->headers->set('Cache-Control', 'no-store');
        if ($request->isSecure()) {
            $r->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $r;
    }
}
