<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnforceSessionLifetime
{
    public function handle(Request $request, Closure $next): Response
    {
        $now = now()->timestamp;
        $privileged = $request->user()->isSuperadmin() || $request->user()->hasRole('PC_BPH');
        $idleLimit = ($privileged ? 30 : 60) * 60;
        $absoluteLimit = ($privileged ? 8 : 12) * 60 * 60;
        $started = (int) $request->session()->get('auth_started_at', $now);
        $lastSeen = (int) $request->session()->get('last_seen_at', $now);

        if ($now - $lastSeen > $idleLimit || $now - $started > $absoluteLimit) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'Sesi berakhir. Silakan masuk kembali.']);
        }

        $request->session()->put(['auth_started_at' => $started, 'last_seen_at' => $now]);

        return $next($request);
    }
}
