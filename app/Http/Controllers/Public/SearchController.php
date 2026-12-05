<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\SearchService;
use App\Services\SeoService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SearchController extends Controller
{
    public function __invoke(Request $request, SearchService $search, SeoService $seo): Response
    {
        $query = trim((string) $request->query('q', ''));

        return Inertia::render('Search', [
            'query' => $query,
            'articles' => $search->search($query, $request->integer('page', 1)),
            'seo' => $seo->search($query),
        ]);
    }
}
