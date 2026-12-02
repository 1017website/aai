<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class Secretariat
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user()?->staff, 403);

        return $next($request);
    }
}
