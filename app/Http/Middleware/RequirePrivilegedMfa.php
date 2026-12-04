<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequirePrivilegedMfa
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (($user->isSuperadmin() || $user->hasRole('PC_BPH')) && ! $user->two_factor_confirmed_at) {
            return redirect()->route('profile.security')->with('warning', 'Aktifkan verifikasi dua langkah untuk melanjutkan.');
        }

        return $next($request);
    }
}
