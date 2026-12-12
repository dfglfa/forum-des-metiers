<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps the guest account read-only. Deny by default: on every route that requires a login, a
 * guest may only call what is listed here, so new endpoints are closed to guests automatically.
 */
class RestrictGuest
{
    private const ALLOWED = [
        'GET api/consultant-directory',
        'GET api/auth/guest/me',
        'POST api/auth/guest/logout', // only ends the guest's own session
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();
        $method = $request->isMethod('HEAD') ? 'GET' : $request->method();

        // Public routes stay reachable even if the browser still sends a guest token along.
        if (in_array('auth:sanctum', $route->gatherMiddleware(), true)
            && $request->user('sanctum')?->isGuest()
            && ! in_array("{$method} {$route->uri()}", self::ALLOWED, true)
        ) {
            return response()->json(['message' => __('messages.forbidden')], 403);
        }

        return $next($request);
    }
}
