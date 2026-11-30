<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveUser
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->active === false) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $message = 'Esta conta está inativa.';
            abort_if($request->expectsJson(), 403, $message);

            return to_route('login')->withErrors(['email' => $message]);
        }

        return $next($request);
    }
}
