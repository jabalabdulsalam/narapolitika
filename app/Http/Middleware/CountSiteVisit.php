<?php

namespace App\Http\Middleware;

use App\Services\ViewCounterService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CountSiteVisit
{
    public function __construct(private ViewCounterService $views) {}

    /**
     * Count successful public page loads; skips prefetches and partial reloads, which are not new pages.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->isMethod('GET')
            && $response->getStatusCode() === 200
            && $request->header('Purpose') !== 'prefetch'
            && ! $request->hasHeader('X-Inertia-Partial-Data')) {
            $this->views->recordVisit($request->session(), $request->userAgent());
        }

        return $response;
    }
}
