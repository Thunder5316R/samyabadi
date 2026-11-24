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

        // Fonts and scripts are self-hosted, so the policy stays strict. Google's ad hosts are allowed
        // only on public pages and only while an AdSense slot is switched on.
        $media = (string) config('samyabadi.media_origin', '');
        $ads = ! $admin && \App\Models\AdSlot::query()->where('type', 'adsense')->where('is_active', true)->exists();
        $g = $ads ? ' https://pagead2.googlesyndication.com https://*.googlesyndication.com https://*.doubleclick.net https://www.google.com https://*.gstatic.com https://*.adtrafficquality.google' : '';
        $h->set('Content-Security-Policy', implode('; ', [
            "default-src 'self'",
            "script-src 'self'".$g,
            "style-src 'self'",
            "img-src 'self' data: blob: ".$media.$g,
            "font-src 'self'",
            "connect-src 'self'".$g,
            "frame-src 'self' ".$media.' https://www.youtube-nocookie.com'.$g,
            "object-src 'none'",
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
