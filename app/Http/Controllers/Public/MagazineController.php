<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\MagazineService;
use App\Services\SeoService;
use Inertia\Inertia;
use Inertia\Response;

class MagazineController extends Controller
{
    public function index(MagazineService $magazines, SeoService $seo): Response
    {
        return Inertia::render('Magazine/Index', [
            'issues' => $magazines->publishedIssues(),
            'seo' => $seo->page(null, 'E-Tabloid', route('magazines.index')),
        ]);
    }

    public function show(string $slug, MagazineService $magazines, SeoService $seo): Response
    {
        $issue = $magazines->publishedIssue($slug);

        return Inertia::render('Magazine/Show', [
            'issue' => $issue,
            'indexUrl' => route('magazines.index', absolute: false),
            'seo' => $seo->page(null, $issue->title, route('magazines.show', $slug)),
        ]);
    }
}
