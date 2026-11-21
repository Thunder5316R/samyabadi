<?php

namespace App\Http\Middleware;

use App\Models\SecurityLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Every admin request needs: a logged-in, active user who passed 2FA in this session,
 * and who has not been idle longer than the configured limit.
 */
class AdminAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();
        $session = $request->session();

        if (! $user || ! $session->get('auth.2fa_passed')) {
            return $this->out($request);
        }
        if (! $user->is_active) {
            SecurityLog::record('auth.blocked_inactive', $user, [], 'warn');

            return $this->out($request);
        }
        $idle = (int) config('samyabadi.idle_minutes', 120) * 60;
        $last = (int) $session->get('auth.last_seen', time());
        if (time() - $last > $idle) {
            SecurityLog::record('auth.idle_logout', $user);

            return $this->out($request, 'নিষ্ক্রিয় থাকায় লগআউট হয়েছে। আবার লগইন করুন।');
        }
        $session->put('auth.last_seen', time());
        app()->setLocale($user->locale === 'en' ? 'en' : 'bn');

        return $next($request);
    }

    private function out(Request $request, ?string $msg = null): Response
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('status', $msg);
    }
}
