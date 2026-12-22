<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Lets only the docs embed this app, and keeps it out of search indexes. */
final class OnlyFramedByDocs
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $ancestors = implode(' ', config('playground.docs_origins')) ?: "'none'";
        $response->headers->set('Content-Security-Policy', "frame-ancestors {$ancestors}");
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response;
    }
}
