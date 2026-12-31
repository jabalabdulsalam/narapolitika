<?php

namespace App\Http\Middleware;

use App\Services\PublicLayoutService;
use App\Services\ThemeService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'public';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        // Switching themes swaps every page component, so open tabs must do a full reload.
        return parent::version($request).':'.app(ThemeService::class)->active()->slug;
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'layout' => fn () => app(PublicLayoutService::class)->layoutData(),
            'theme' => fn () => app(ThemeService::class)->activeForPublic(),
            // Per request, never in the cached layout data: it switches the header button and hides sign-up prompts.
            'authenticated' => fn (): bool => $request->user() !== null,
        ];
    }
}
