<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** One address for the site: www.siebi.sk moves to siebi.sk for good. */
class CanonicalHost
{
    public function handle(Request $request, Closure $next): Response
    {
        // Only reads are moved: a redirected form post would lose its session, and with it the visitor's text.
        if ($request->getHost() === 'www.siebi.sk' && $request->isMethodSafe()) {
            return redirect()->away('https://siebi.sk'.$request->getRequestUri(), 301);
        }

        return $next($request);
    }
}
