<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnforceSessionLimits
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $startedAt = (int) $request->session()->get('authenticated_at', 0);
            if ($startedAt === 0) {
                $request->session()->put('authenticated_at', time());
            } elseif (time() - $startedAt >= 8 * 60 * 60) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->with('success', 'Sesi berakhir. Silakan masuk kembali.');
            }
        }

        return $next($request);
    }
}
