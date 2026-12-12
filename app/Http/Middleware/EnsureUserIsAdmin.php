<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        // Named guard: buyers sign in on the "customer" guard and must never count here.
        abort_unless($request->user('web')?->isAdmin(), 403);

        return $next($request);
    }
}
