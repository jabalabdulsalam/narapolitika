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
        $detail = $magazines->issueDetail($slug);

        return Inertia::render('Magazine/Detail', [
            'detail' => $detail,
            // Only needed to lay the pages out in the browser for their page numbers, so it loads after the first paint.
            'issue' => Inertia::defer(fn () => $magazines->publishedIssue($slug)),
            'indexUrl' => route('magazines.index', absolute: false),
            'seo' => $seo->magazineIssue($detail->issue),
        ]);
    }

    public function read(string $slug, MagazineService $magazines, SeoService $seo): Response
    {
        $detail = $magazines->issueDetail($slug);

        return Inertia::render('Magazine/Show', [
            'issue' => $magazines->publishedIssue($slug),
            'closeUrl' => $detail->issue->url,
            'seo' => $seo->magazineIssue($detail->issue),
        ]);
    }
}
