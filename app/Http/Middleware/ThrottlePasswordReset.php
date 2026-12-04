<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class ThrottlePasswordReset
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('POST') && $request->is('forgot-password')) {
            $key = 'password-reset:'.Str::lower((string) $request->input('email')).'|'.$request->ip();
            if (RateLimiter::tooManyAttempts($key, 3)) {
                throw ValidationException::withMessages(['email' => 'Terlalu banyak permintaan. Coba lagi nanti.']);
            }
            RateLimiter::hit($key, 3600);
        }

        return $next($request);
    }
}
