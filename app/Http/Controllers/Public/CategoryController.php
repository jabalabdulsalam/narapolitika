<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\PublicArticleService;
use App\Services\SeoService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function __invoke(Request $request, string $slug, PublicArticleService $articles, SeoService $seo): Response
    {
        $category = Category::query()->active()->where('slug', $slug)->with('parent')->firstOrFail();
        $page = $request->integer('page', 1);

        return Inertia::render('Category/Show', [
            'title' => $category->name,
            'description' => $category->description,
            'articles' => $articles->paginateCategory($category, $page),
            'seo' => $seo->category($category, $page),
        ]);
    }
}
