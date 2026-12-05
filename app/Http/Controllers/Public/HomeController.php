<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\HomepageService;
use App\Services\SeoService;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(HomepageService $homepage, SeoService $seo): Response
    {
        return Inertia::render('Home', [
            'home' => $homepage->homeData(),
            'seo' => $seo->home(),
        ]);
    }
}
