<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * This is a JSON-only API (see the task: "Return JSON responses").
 *
 * Clients that forget the Accept header (curl, some Postman setups)
 * used to get Laravel's HTML error pages for 401 / 404 / 405 / 422
 * responses instead of JSON. Forcing the header here makes every
 * API response — including errors thrown before the controller runs,
 * such as route-model-binding 404s — return JSON.
 */
class ForceJsonResponse
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $request->headers->set('Accept', 'application/json');

        return $next($request);
    }
}
