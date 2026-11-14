<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        abort_unless(
            $request->user() !== null
                && $request->user()->is_active
                && in_array($request->user()->role?->slug, $roles, true),
            Response::HTTP_FORBIDDEN,
        );

        return $next($request);
    }
}
