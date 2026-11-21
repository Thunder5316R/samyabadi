<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $res = $next($request);
        $h = $res->headers;
        $admin = $request->is('admin', 'admin/*');

        // Fonts and scripts are self-hosted, so the policy can stay strict. AdSense hosts get added with the ads phase.
        $h->set('Content-Security-Policy', implode('; ', [
            "default-src 'self'",
            "script-src 'self'",
            "style-src 'self'",
            "img-src 'self' data: blob: ".config('samyabadi.media_origin', ''),
            "font-src 'self'",
            "connect-src 'self'",
            "frame-src https://www.youtube-nocookie.com https://www.facebook.com",
            "form-action 'self'",
            "base-uri 'self'",
            $admin ? "frame-ancestors 'none'" : "frame-ancestors 'self'",
        ]));
        $h->set('X-Content-Type-Options', 'nosniff');
        $h->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $h->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $h->set('X-Frame-Options', $admin ? 'DENY' : 'SAMEORIGIN');
        if ($request->isSecure()) {
            $h->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        if ($admin) {
            $h->set('X-Robots-Tag', 'noindex, nofollow');
            $h->set('Cache-Control', 'no-store, private');
        }

        return $res;
    }
}
