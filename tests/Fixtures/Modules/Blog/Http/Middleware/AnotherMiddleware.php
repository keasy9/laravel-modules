<?php

namespace Modules\Blog\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AnotherMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        return $next($request);
    }
}
