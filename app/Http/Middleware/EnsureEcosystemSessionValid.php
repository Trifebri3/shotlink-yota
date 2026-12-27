<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class EnsureEcosystemSessionValid
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $sid = $request->session()->get('p_oidc_sid');
            $sub = $request->session()->get('p_oidc_sub');
            if (($sid && Cache::has("oidc_revoked_sid:{$sid}")) || ($sub && Cache::has("oidc_revoked_sub:{$sub}"))) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('p.dashboard');
            }
        }

        return $next($request);
    }
}
