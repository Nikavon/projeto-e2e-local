<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;
use Symfony\Component\HttpFoundation\Response;

class CheckPendingForcedLogout
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (auth()->user()?->hasPendingForcedLogout()) {
            auth()->user()->clearPendingForcedLogout();

            return app(AuthenticatedSessionController::class)->destroy($request);
        }

        return $next($request);
    }
}
